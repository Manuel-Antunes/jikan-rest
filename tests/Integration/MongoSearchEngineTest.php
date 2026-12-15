<?php

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Tests\Integration;

use App\Models\Anime;
use App\Models\Character;
use App\Models\Producers;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/**
 * The REST searches on SCOUT_DRIVER=mongo (MongoDB `$text`), the driver the suite otherwise never runs: the same
 * endpoints are covered on Typesense by the other search tests.
 */
class MongoSearchEngineTest extends IntegrationTestCase
{
    use UsesSyntheticMongoDbTransaction;

    protected function setUp(): void
    {
        parent::setUp();
        config(['scout.driver' => 'mongo']);
    }

    private function title(string $title): array
    {
        return ['title' => $title, 'title_english' => $title, 'title_japanese' => $title, 'title_synonyms' => [$title]];
    }

    private function search(string $uri, array $params): array
    {
        return $this->getJsonResponse($params, $uri.'?'.http_build_query($params));
    }

    private function malIds(array $content): array
    {
        return collect($content['data'])->pluck('mal_id')->map(fn ($id) => (int) $id)->all();
    }

    public function test_query_matches_only_the_searched_text()
    {
        $matching = Anime::factory(3)->create($this->title('cowboy bebop'));
        Anime::factory(4)->create($this->title('something else'));

        $content = $this->search('/v4/anime', ['q' => 'bebop']);

        $this->assertStatus(200);
        $this->assertPaginationData(3, 3);
        $this->assertEqualsCanonicalizing($matching->pluck('mal_id')->all(), $this->malIds($content));
    }

    public function test_best_text_match_comes_first()
    {
        $once = Anime::factory()->create($this->title('bebop'));
        $thrice = Anime::factory()->create(['title' => 'bebop bebop bebop', 'title_japanese' => 'bebop']);

        $content = $this->search('/v4/anime', ['q' => 'bebop']);

        $this->assertSame([$thrice->mal_id, $once->mal_id], $this->malIds($content));
    }

    public function test_order_by_wins_over_the_text_match()
    {
        $low = Anime::factory()->create([...$this->title('bebop bebop bebop'), 'score' => 5.5]);
        $high = Anime::factory()->create([...$this->title('bebop'), 'score' => 9.1]);

        $content = $this->search('/v4/anime', ['q' => 'bebop', 'order_by' => 'score', 'sort' => 'desc']);
        $this->assertSame([$high->mal_id, $low->mal_id], $this->malIds($content));

        $content = $this->search('/v4/anime', ['q' => 'bebop', 'order_by' => 'score', 'sort' => 'asc']);
        $this->assertSame([$low->mal_id, $high->mal_id], $this->malIds($content));
    }

    public function test_filters_narrow_the_text_match_and_the_totals()
    {
        Anime::factory(2)->create([...$this->title('bebop'), 'type' => 'TV', 'score' => 8.0]);
        Anime::factory(2)->create([...$this->title('bebop'), 'type' => 'Movie', 'score' => 8.0]);
        Anime::factory(1)->create([...$this->title('bebop'), 'type' => 'TV', 'score' => 4.0]);

        $this->search('/v4/anime', ['q' => 'bebop', 'type' => 'tv', 'min_score' => 6]);

        $this->assertStatus(200);
        $this->assertPaginationData(2, 2);
    }

    public function test_pagination_totals_cover_the_whole_match()
    {
        Anime::factory(5)->create($this->title('bebop'));
        Anime::factory(3)->create($this->title('other'));

        $content = $this->search('/v4/anime', ['q' => 'bebop', 'limit' => 2, 'page' => 3]);

        $this->assertStatus(200);
        $this->assertPaginationData(1, 5, 2);
        $this->lastResponse->assertJsonPath('pagination.current_page', 3);
        $this->lastResponse->assertJsonPath('pagination.last_visible_page', 3);
        $this->lastResponse->assertJsonPath('pagination.has_next_page', false);
        $this->assertCount(1, $content['data']);

        $this->search('/v4/anime', ['q' => 'bebop', 'limit' => 2, 'page' => 1]);
        $this->lastResponse->assertJsonPath('pagination.has_next_page', true);
    }

    public function test_empty_query_lists_everything_by_mal_id()
    {
        $animes = Anime::factory(4)->state(new Sequence(...array_map(fn ($id) => ['mal_id' => $id], [40, 10, 30, 20])))->create();

        $content = $this->search('/v4/anime', ['q' => '']);

        $this->assertPaginationData(4, 4);
        $this->assertSame([10, 20, 30, 40], $this->malIds($content));
        // the engine itself lists the collection for a blank query too
        $this->assertCount(4, Anime::search('')->get());
    }

    public function test_searches_the_other_models()
    {
        $character = Character::factory()->create(['name' => 'Okabe, Rintarou']);
        Character::factory(2)->create(['name' => 'Makise, Kurisu']);
        $producer = Producers::factory()->create(['name' => 'Sunrise']);
        Producers::factory()->create(['name' => 'Bones']);

        $this->search('/v4/characters', ['q' => 'Okabe']);
        $this->assertPaginationData(1, 1);
        $this->lastResponse->assertJsonPath('data.0.mal_id', $character->mal_id);

        $content = $this->search('/v4/producers', ['q' => 'Sunrise', 'order_by' => 'favorites', 'sort' => 'desc']);
        $this->assertPaginationData(1, 1);
        $this->assertSame([$producer->mal_id], $this->malIds($content));
    }

    public function test_the_legacy_driver_names_mean_mongo()
    {
        $original = $_ENV['SCOUT_DRIVER'] ?? null;
        $setEnv = function (?string $value) {
            $_ENV['SCOUT_DRIVER'] = $_SERVER['SCOUT_DRIVER'] = $value;
            $value === null ? putenv('SCOUT_DRIVER') : putenv("SCOUT_DRIVER=$value");
        };
        try {
            foreach ([null, '', 'null', 'none', 'mongo'] as $value) {
                $setEnv($value);
                $this->assertSame('mongo', (require base_path('config/scout.php'))['driver'], var_export($value, true));
            }
            $setEnv('typesense');
            $this->assertSame('typesense', (require base_path('config/scout.php'))['driver']);
        } finally {
            $setEnv($original);
        }
    }
}
