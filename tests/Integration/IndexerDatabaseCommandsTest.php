<?php

namespace Tests\Integration;

use App\Models\Character;
use App\Models\Person;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Jikan\Model\Genre\AnimeGenreList;
use Jikan\Model\Genre\AnimeGenreListItem;
use Jikan\Model\Genre\MangaGenreList;
use Jikan\Model\Genre\MangaGenreListItem;
use Jikan\Model\Magazine\MagazineList;
use Jikan\Model\Magazine\MagazineListItem;
use Jikan\MyAnimeList\MalClient;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\UsesFakeIndexerRemote;
use Tests\Concerns\UsesFakeMyAnimeList;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;
use Tests\Support\FakeHttpsStream;
use Tests\Support\SleepLog;

/**
 * The indexer commands that write to (or read from) MongoDB themselves: the genre and magazine lists
 * (`indexer:genres`, `indexer:common`), the sweeps that delete what MyAnimeList no longer lists, `indexer:harvest`
 * (new characters and people found in an anime's payload) and the database sources of `indexer:items`.
 * MyAnimeList, the remote id cache and this app's own REST API are fakes; the database is real.
 */
final class IndexerDatabaseCommandsTest extends IntegrationTestCase
{
    use UsesFakeIndexerRemote;
    use UsesFakeMyAnimeList;
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['explicit_genres_anime', 'explicit_genres_manga', 'themes_anime', 'themes_manga', 'demographics_anime', 'demographics_manga', 'genres_manga', 'genres_anime', 'magazines'] as $table) {
            DB::table($table)->truncate();
        }
    }

    private function item(string $class, int $id, string $name, int $count = 1): object
    {
        return $this->jikanModel($class, ['malId' => $id, 'name' => $name, 'url' => "https://example.test/genre/{$id}", 'count' => $count]);
    }

    private function mal(array $answers): void
    {
        $client = \Mockery::mock(MalClient::class);
        foreach ($answers as $method => $answer) {
            $client->shouldReceive($method)->once()->andReturn($answer);
        }
        $this->app->instance('JikanParser', $client);
    }

    private function genreLists(string $animeActionName = 'Action'): array
    {
        $anime = fn (string $kind, int $id, string $name) => [$kind => [$this->item(AnimeGenreListItem::class, $id, $name, 10)]];
        $manga = fn (string $kind, int $id, string $name) => [$kind => [$this->item(MangaGenreListItem::class, $id, $name, 20)]];

        return [
            'getAnimeGenres' => $this->jikanModel(AnimeGenreList::class, $anime('genres', 1, $animeActionName) + $anime('explicitGenres', 9, 'Hentai') + $anime('themes', 50, 'Isekai') + $anime('demographics', 27, 'Shounen')),
            'getMangaGenres' => $this->jikanModel(MangaGenreList::class, $manga('genres', 1, 'Action') + $manga('explicitGenres', 12, 'Ecchi') + $manga('themes', 60, 'Samurai') + $manga('demographics', 41, 'Seinen')),
        ];
    }

    public function test_genres_store_every_list_of_anime_and_manga_in_its_own_collection(): void
    {
        $this->mal($this->genreLists());

        [$code, $output] = $this->runCommand('indexer:genres');

        $this->assertSame(0, $code);
        $this->assertSame(['mal_id' => 1, 'name' => 'Action', 'url' => 'https://example.test/genre/1', 'count' => 10], $this->row('genres_anime', 1));
        $this->assertSame('Hentai', $this->row('explicit_genres_anime', 9)['name']);
        $this->assertSame('Isekai', $this->row('themes_anime', 50)['name']);
        $this->assertSame('Shounen', $this->row('demographics_anime', 27)['name']);
        $this->assertSame(20, $this->row('genres_manga', 1)['count']);
        $this->assertSame('Ecchi', $this->row('explicit_genres_manga', 12)['name']);
        $this->assertSame('Samurai', $this->row('themes_manga', 60)['name']);
        $this->assertSame('Seinen', $this->row('demographics_manga', 41)['name']);
        $this->assertStringContainsString('Parsed 1 anime genres', $output);
        $this->assertStringContainsString('Parsed 1 manga demographics', $output);
    }

    public function test_running_genres_again_updates_the_entries_instead_of_duplicating_them(): void
    {
        $this->mal($this->genreLists());
        $this->runCommand('indexer:genres');
        $this->mal($this->genreLists(animeActionName: 'Action & Adventure'));

        $this->runCommand('indexer:genres');

        $this->assertSame(1, DB::table('genres_anime')->where('mal_id', 1)->count());
        $this->assertSame('Action & Adventure', $this->row('genres_anime', 1)['name']);
        $this->assertSame(1, DB::table('genres_manga')->count());
    }

    public function test_common_stores_the_magazines_and_updates_the_ones_it_already_knows(): void
    {
        DB::table('magazines')->insert(['mal_id' => 2, 'name' => 'Old name', 'url' => 'old', 'count' => 1]);
        $this->mal(['getMagazines' => $this->jikanModel(MagazineList::class, ['magazines' => [
            $this->item(MagazineListItem::class, 1, 'Shonen Jump', 100),
            $this->item(MagazineListItem::class, 2, 'Weekly Magazine', 50),
        ]])]);

        [$code, $output] = $this->runCommand('indexer:common');

        $this->assertSame(0, $code);
        $this->assertSame(2, DB::table('magazines')->count());
        $this->assertSame(['Shonen Jump', 100], [$this->row('magazines', 1)['name'], $this->row('magazines', 1)['count']]);
        $this->assertSame(['Weekly Magazine', 50], [$this->row('magazines', 2)['name'], $this->row('magazines', 2)['count']]);
        $this->assertStringContainsString('Parsed 2 magazines', $output);
    }

    public function test_sweeps_of_an_empty_collection_delete_nothing(): void
    {
        $this->serveIdCache('anime', sfw: [1]);
        $this->serveIdCache('manga', sfw: [1]);

        [$animeCode] = $this->runCommand('indexer:anime-sweep');
        [$mangaCode] = $this->runCommand('indexer:manga-sweep');

        $this->assertSame([0, 0], [$animeCode, $mangaCode]);
        $this->assertSame(0, DB::table('anime')->count() + DB::table('manga')->count());
    }

    /** @return array<string, array{string, string}> */
    public static function sweeps(): array
    {
        return ['anime' => ['indexer:anime-sweep', 'anime'], 'manga' => ['indexer:manga-sweep', 'manga']];
    }

    #[DataProvider('sweeps')]
    public function test_sweeps_delete_the_entries_the_id_cache_no_longer_lists_and_keep_the_others(string $command, string $table): void
    {
        DB::table($table)->insert([
            ['mal_id' => 1, 'request_hash' => "{$table}:1"],
            ['mal_id' => 2, 'request_hash' => "{$table}:2"],
            ['mal_id' => 3, 'request_hash' => "{$table}:3"],
            ['mal_id' => 4, 'request_hash' => "{$table}:4"],
        ]);
        // 2 and 4 were removed from MyAnimeList; 9 was never stored (nothing to do about it)
        $this->serveIdCache($table, sfw: [1, 9], nsfw: [3]);

        [$code, $output] = $this->runCommand($command);

        $this->assertSame(0, $code);
        $this->assertEqualsCanonicalizing([1, 3], DB::table($table)->pluck('mal_id')->all());
        $this->assertStringContainsString('Removing', $output);
    }

    public function test_harvest_creates_the_characters_and_people_of_an_anime_payload_once_each(): void
    {
        DB::table('anime')->insert([['mal_id' => 5, 'request_hash' => 'anime:5'], ['mal_id' => 6, 'request_hash' => 'anime:6']]);
        Character::query()->insert(['mal_id' => 100, 'name' => 'Already here', 'request_hash' => 'character:100']);
        $this->serve([
            self::APP_URL.'/v4/anime/5' => ['characters' => [['mal_id' => 100, 'name' => 'Ignored'], ['mal_id' => 101, 'name' => 'Spike', 'url' => 'https://example.test/c/101'], ['name' => 'no id']], 'staff' => [['mal_id' => 700, 'name' => 'Director']]],
            self::APP_URL.'/v4/anime/6' => ['characters' => [['mal_id' => 101, 'name' => 'Spike again']], 'staff' => []],
        ]);

        [$code, $output] = $this->runCommand('indexer:harvest', ['family' => 'anime', '--kind' => 'anime', '--delay' => 3]);

        $this->assertSame(0, $code);
        $this->assertEqualsCanonicalizing([100, 101], Character::pluck('mal_id')->all());
        $this->assertSame('Already here', Character::where('mal_id', 100)->first()->name, 'an existing character is left alone');
        $this->assertSame('Spike', Character::where('mal_id', 101)->first()->name, 'the first sighting wins');
        $this->assertSame([700], Person::pluck('mal_id')->all());
        $this->assertSame([3], SleepLog::$calls, 'it pauses between entries but not after the last');
        $this->assertStringContainsString('2 new characters/people indexed', $output);
        Storage::assertMissing('indexer/harvest_anime_save');
    }

    public function test_harvest_stores_every_several_new_characters_and_people_under_the_canonical_key_the_crawl_path_uses(): void
    {
        DB::table('anime')->insert(['mal_id' => 5, 'request_hash' => 'anime:5']);
        $this->serve([self::APP_URL.'/v4/anime/5' => [
            'characters' => [['mal_id' => 201, 'name' => 'First'], ['mal_id' => 202, 'name' => 'Second'], ['mal_id' => 203, 'name' => 'Third']],
            'staff' => [['mal_id' => 701, 'name' => 'Director'], ['mal_id' => 702, 'name' => 'Composer']],
        ]]);

        [$code, $output] = $this->runCommand('indexer:harvest', ['family' => 'anime', '--kind' => 'anime', '--delay' => 0]);

        $this->assertSame(0, $code);
        $this->assertEqualsCanonicalizing([201, 202, 203], Character::pluck('mal_id')->all());
        $this->assertEqualsCanonicalizing([701, 702], Person::pluck('mal_id')->all());
        $this->assertEqualsCanonicalizing(['character:201', 'character:202', 'character:203'], Character::pluck('request_hash')->all());
        $this->assertEqualsCanonicalizing(['person:701', 'person:702'], Person::pluck('request_hash')->all());
        $this->assertSame(Character::canonicalKey(201), Character::where('mal_id', 201)->value('request_hash'));
        $this->assertStringNotContainsString('E11000', $output);
        $this->assertStringContainsString('5 new characters/people indexed', $output);
        Storage::assertMissing('indexer/harvest_anime_failed');
    }

    public function test_harvest_no_staff_skips_the_people(): void
    {
        DB::table('anime')->insert(['mal_id' => 5, 'request_hash' => 'anime:5']);
        $this->serve([self::APP_URL.'/v4/anime/5' => ['characters' => [], 'staff' => [['mal_id' => 700, 'name' => 'Director']]]]);

        $this->runCommand('indexer:harvest', ['family' => 'anime', '--kind' => 'anime', '--delay' => 0, '--no-staff' => true]);

        $this->assertSame(0, Person::count());
        $this->assertSame(['/v4/anime/5'], $this->requestedPaths());
    }

    public function test_harvest_asks_the_characters_endpoint_when_the_payload_has_none(): void
    {
        DB::table('anime')->insert(['mal_id' => 5, 'request_hash' => 'anime:5']);
        $this->serve([
            self::APP_URL.'/v4/anime/5' => ['data' => []],
            self::APP_URL.'/v4/anime/5/characters' => ['data' => [['mal_id' => 300, 'name' => 'Faye']]],
            self::APP_URL.'/v4/anime/5/staff' => ['data' => [['mal_id' => 800, 'name' => 'Composer']]],
        ]);

        $this->runCommand('indexer:harvest', ['family' => 'anime', '--kind' => 'anime', '--delay' => 0]);

        $this->assertSame([300], Character::pluck('mal_id')->all());
        $this->assertSame([800], Person::pluck('mal_id')->all());
    }

    public function test_harvest_records_the_entries_that_were_not_found_or_failed_and_keeps_going(): void
    {
        DB::table('anime')->insert([['mal_id' => 1, 'request_hash' => 'anime:1'], ['mal_id' => 2, 'request_hash' => 'anime:2'], ['mal_id' => 3, 'request_hash' => 'anime:3']]);
        $this->serve([
            // 1 is not served: the request itself fails
            self::APP_URL.'/v4/anime/2' => ['status' => 404, 'type' => 'BadResponseException', 'error' => 'Resource does not exist'],
            self::APP_URL.'/v4/anime/3' => ['characters' => [['mal_id' => 9, 'name' => 'Nine']], 'staff' => []],
        ]);

        [, $output] = $this->runCommand('indexer:harvest', ['family' => 'anime', '--kind' => 'anime', '--delay' => 0]);

        $this->assertEqualsCanonicalizing([1, 2], json_decode(Storage::get('indexer/harvest_anime_failed')));
        $this->assertSame([9], Character::pluck('mal_id')->all());
        $this->assertStringContainsString('[SKIPPED] Anime 2 not found (404)', $output);
        $this->assertStringContainsString('2 entries failed', $output);
    }

    public function test_harvest_resume_and_index_skip_the_entries_already_done(): void
    {
        DB::table('anime')->insert([['mal_id' => 1, 'request_hash' => 'anime:1'], ['mal_id' => 2, 'request_hash' => 'anime:2'], ['mal_id' => 3, 'request_hash' => 'anime:3']]);
        $this->serve([self::APP_URL.'/v4/anime/2' => $empty = ['characters' => [], 'staff' => []], self::APP_URL.'/v4/anime/3' => $empty]);
        $ids = DB::table('anime')->pluck('mal_id')->all();
        Storage::put('indexer/harvest_anime_save', '1');

        [, $output] = $this->runCommand('indexer:harvest', ['family' => 'anime', '--kind' => 'anime', '--delay' => 0, '--resume' => true]);

        $this->assertStringContainsString('Resuming from index: 1', $output);
        $this->assertSame(array_map(fn ($id) => "/v4/anime/{$id}", array_slice($ids, 1)), $this->requestedPaths());

        FakeHttpsStream::$requested = [];
        [, $output] = $this->runCommand('indexer:harvest', ['family' => 'anime', '--kind' => 'anime', '--delay' => 0, '--index' => 99]);
        $this->assertStringContainsString('Invalid index; set back to 0', $output);
        $this->assertCount(3, $this->requestedPaths());
    }

    public function test_items_can_take_the_ids_from_the_indexed_anime_instead_of_the_cache(): void
    {
        DB::table('anime')->insert([['mal_id' => 4, 'request_hash' => 'anime:4'], ['mal_id' => 8, 'request_hash' => 'anime:8']]);
        $this->serve([self::APP_URL.'/v4/anime/4' => '{}', self::APP_URL.'/v4/anime/8' => '{}']);

        [$code, $output] = $this->runCommand('indexer:items', ['family' => 'anime', '--source' => 'harvest', '--delay' => 0]);

        $this->assertSame(0, $code);
        $this->assertStringContainsString('Harvesting anime ids from existing database', $output);
        $this->assertEqualsCanonicalizing(['/v4/anime/4', '/v4/anime/8'], $this->requestedPaths());
        $this->assertNotContains(self::ID_CACHE.'/anime_cache.json', FakeHttpsStream::$requested);
    }

    public function test_items_auto_source_falls_back_to_the_database_when_the_cache_cannot_be_read(): void
    {
        DB::table('manga')->insert([['mal_id' => 15, 'request_hash' => 'manga:15']]);
        $this->serve([self::APP_URL.'/v4/manga/15' => '{}']);

        [, $output] = $this->runCommand('indexer:items', ['family' => 'manga', '--delay' => 0]);

        $this->assertStringContainsString('No purarue cache found, harvesting from database', $output);
        $this->assertSame(['/v4/manga/15'], $this->requestedPaths());
    }

    private function row(string $table, int $malId): array
    {
        $row = DB::table($table)->where('mal_id', $malId)->first();
        $this->assertNotNull($row, "{$table} has no entry {$malId}");

        return array_diff_key((array) $row, ['_id' => true, 'id' => true]);
    }
}
