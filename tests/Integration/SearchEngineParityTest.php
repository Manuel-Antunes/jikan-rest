<?php

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Tests\Integration;

use App\Models\Anime;
use Illuminate\Database\Eloquent\Factories\Sequence;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/**
 * The same filtered, sorted and paged search answers the same on `typesense` and `mongo`: the engines only differ in
 * how they find the text, the REST filters and totals must not depend on them.
 */
class SearchEngineParityTest extends IntegrationTestCase
{
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    protected function setUp(): void
    {
        parent::setUp();
        $this->searchIndexModelCleanupList = [Anime::class];

        $genre = fn (int $id) => [['mal_id' => $id, 'type' => 'anime', 'name' => "Genre $id", 'url' => "https://myanimelist.net/anime/genre/$id"]];
        $title = 'parity anime';
        // created while Typesense is the engine: it indexes them; the same documents are what the mongo engine searches
        Anime::factory(8)->state(new Sequence(
            ['type' => 'TV', 'status' => 'Finished Airing', 'rating' => 'PG-13 - Teens 13 or older', 'score' => 8.5, 'genres' => $genre(1), 'demographics' => []],
            ['type' => 'TV', 'status' => 'Currently Airing', 'rating' => 'R - 17+ (violence & profanity)', 'score' => 7.25, 'genres' => $genre(2), 'demographics' => []],
            ['type' => 'Movie', 'status' => 'Finished Airing', 'rating' => 'G - All Ages', 'score' => 6.75, 'genres' => $genre(1), 'demographics' => $genre(15)],
            ['type' => 'OVA', 'status' => 'Not yet aired', 'rating' => 'PG - Children', 'score' => null, 'genres' => $genre(3), 'demographics' => []],
            ['type' => 'TV', 'status' => 'Finished Airing', 'rating' => 'Rx - Hentai', 'score' => 5.5, 'genres' => $genre(12), 'demographics' => []],
            ['type' => 'TV', 'status' => 'Finished Airing', 'rating' => 'PG-13 - Teens 13 or older', 'score' => 9.25, 'genres' => $genre(2), 'demographics' => $genre(27)],
            ['type' => 'TV', 'status' => 'Finished Airing', 'rating' => 'PG-13 - Teens 13 or older', 'score' => 3.5, 'genres' => $genre(1), 'demographics' => []],
            ['type' => 'Movie', 'status' => 'Currently Airing', 'rating' => 'G - All Ages', 'score' => 8.0, 'genres' => $genre(2), 'demographics' => []],
        ))->create([
            'titles' => [['type' => 'Default', 'title' => $title]],
            'title' => $title,
            'title_english' => $title,
            'title_japanese' => $title,
            'title_synonyms' => [$title],
        ]);
        Anime::factory(3)->create();
    }

    public static function searches(): array
    {
        return [
            'text only' => [[]],
            'type' => [['type' => 'tv']],
            'status' => [['status' => 'complete']],
            'status with a space' => [['status' => 'airing']],
            'rating with special characters' => [['rating' => 'r17']],
            'scores' => [['min_score' => 6, 'max_score' => 9]],
            'type, status and score' => [['type' => 'tv', 'status' => 'complete', 'min_score' => 4]],
            'genres' => [['genres' => '2']],
            'genres excluded' => [['genres_exclude' => '2', 'type' => 'tv']],
            'sfw' => [['sfw' => 'true']],
            'unapproved' => [['unapproved' => 'true']],
            'order by score' => [['order_by' => 'score', 'sort' => 'desc'], true],
            'order by score, filtered' => [['order_by' => 'score', 'sort' => 'asc', 'type' => 'tv'], true],
            'second page' => [['limit' => 3, 'page' => 2, 'order_by' => 'score', 'sort' => 'desc'], true],
            'filtered second page' => [['limit' => 2, 'page' => 2, 'order_by' => 'score', 'sort' => 'desc', 'genres' => '1'], true],
        ];
    }

    #[DataProvider('searches')]
    public function test_the_engines_agree(array $params, bool $ordered = false)
    {
        $params['q'] = 'parity';

        config(['scout.driver' => 'typesense']);
        $typesense = $this->get('/v4/anime?'.http_build_query($params))->assertOk()->json();

        config(['scout.driver' => 'mongo']);
        $mongo = $this->get('/v4/anime?'.http_build_query($params))->assertOk()->json();

        $this->assertSame($mongo['pagination'], $typesense['pagination']);
        $ids = fn (array $content) => collect($content['data'])->pluck('mal_id')->all();
        if ($ordered) {
            $this->assertSame($ids($mongo), $ids($typesense));
        } else {
            $this->assertEqualsCanonicalizing($ids($mongo), $ids($typesense));
        }
        $this->assertNotEmpty($mongo['data'], 'the scenario must find something');
    }
}
