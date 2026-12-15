<?php

namespace Tests\Unit\Console;

use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\UsesFakeIndexerRemote;
use Tests\Support\FakeHttpsStream;
use Tests\Support\SleepLog;
use Tests\TestCase;

/**
 * `indexer:anime`, `indexer:manga` and `indexer:items`: they take the ids of the remote MAL id cache (or the ones that
 * failed last time), ask this app's own REST API for each one (which is what makes it fetch and store the entry) and
 * keep a progress file and a failed file so a run can be resumed.
 *
 * The cache, the API and the disk are fakes (see UsesFakeIndexerRemote), and no test waits for a `--delay`.
 */
final class IdCacheIndexersTest extends TestCase
{
    use UsesFakeIndexerRemote;

    /** @return array<string, array{string, array, string, string, string, string}> command, arguments, family, save file, failed file, id list file */
    public static function indexers(): array
    {
        return [
            'indexer:anime' => ['indexer:anime', [], 'anime', 'indexer/indexer_anime.save', 'indexer/indexer_anime.failed', 'indexer/anime_mal_id.json'],
            'indexer:manga' => ['indexer:manga', [], 'manga', 'indexer/indexer_manga.save', 'indexer/indexer_manga.failed', 'indexer/manga_mal_id.json'],
            'indexer:items' => ['indexer:items', ['family' => 'anime', '--source' => 'purarue'], 'anime', 'indexer/items_anime_save', 'indexer/items_anime_failed', 'indexer/anime_mal_id.json'],
        ];
    }

    private function index(string $command, array $arguments, array $options = []): string
    {
        [$code, $output] = $this->runCommand($command, $arguments + $options + ['--delay' => 0]);
        $this->assertSame(0, $code, $output);

        return $output;
    }

    #[DataProvider('indexers')]
    public function test_it_asks_the_api_for_every_id_of_the_cache_in_ascending_order_and_sleeps_the_delay_between_them(string $command, array $arguments, string $family, string $save, string $failed, string $idList): void
    {
        $this->serveIdCache($family, sfw: [30, 10], nsfw: [20]);
        $this->serve([self::APP_URL."/v4/{$family}/10" => '{}', self::APP_URL."/v4/{$family}/20" => '{}', self::APP_URL."/v4/{$family}/30" => '{}']);
        $savedAtEachSleep = [];
        SleepLog::$onSleep = function () use ($save, &$savedAtEachSleep) {
            $savedAtEachSleep[] = Storage::get($save);
        };

        $output = $this->index($command, $arguments, ['--delay' => 2]);

        $this->assertSame(["/v4/{$family}/10", "/v4/{$family}/20", "/v4/{$family}/30"], $this->requestedPaths());
        $this->assertSame([2, 2, 2], SleepLog::$calls);
        // progress is persisted while it runs (the index of the last finished entry) and dropped once the run is over
        $this->assertSame(['0', '0', '1'], $savedAtEachSleep);
        Storage::assertMissing($save);
        $this->assertStringContainsString('3 entries available', $output);
        $this->assertStringContainsString('0 entries failed', $output);
    }

    #[DataProvider('indexers')]
    public function test_it_keeps_the_sorted_id_list_of_the_cache(string $command, array $arguments, string $family, string $save, string $failed, string $idList): void
    {
        $this->serveIdCache($family, sfw: [3, 1], nsfw: [2]);
        $this->serve(array_combine(
            array_map(fn (int $id) => self::APP_URL."/v4/{$family}/{$id}", [1, 2, 3]),
            ['{}', '{}', '{}'],
        ));

        $this->index($command, $arguments);

        $this->assertSame([1, 2, 3], json_decode(Storage::get($idList)));
    }

    #[DataProvider('indexers')]
    public function test_reverse_starts_from_the_end(string $command, array $arguments, string $family, string $save, string $failed, string $idList): void
    {
        $this->serveIdCache($family, sfw: [1, 2, 3]);
        $this->serve(array_combine(
            array_map(fn (int $id) => self::APP_URL."/v4/{$family}/{$id}", [1, 2, 3]),
            ['{}', '{}', '{}'],
        ));

        $this->index($command, $arguments, ['--reverse' => true]);

        $this->assertSame(["/v4/{$family}/3", "/v4/{$family}/2", "/v4/{$family}/1"], $this->requestedPaths());
    }

    #[DataProvider('indexers')]
    public function test_index_starts_from_that_entry_and_an_index_beyond_the_list_starts_over(string $command, array $arguments, string $family, string $save, string $failed, string $idList): void
    {
        $this->serveIdCache($family, sfw: [1, 2, 3]);
        $this->serve(array_combine(
            array_map(fn (int $id) => self::APP_URL."/v4/{$family}/{$id}", [1, 2, 3]),
            ['{}', '{}', '{}'],
        ));

        $this->index($command, $arguments, ['--index' => 2]);
        $this->assertSame(["/v4/{$family}/3"], $this->requestedPaths());

        FakeHttpsStream::$requested = [];
        $output = $this->index($command, $arguments, ['--index' => 50]);
        $this->assertStringContainsString('Invalid index; set back to 0', $output);
        $this->assertSame(["/v4/{$family}/1", "/v4/{$family}/2", "/v4/{$family}/3"], $this->requestedPaths());
    }

    #[DataProvider('indexers')]
    public function test_resume_continues_from_the_saved_position(string $command, array $arguments, string $family, string $save, string $failed, string $idList): void
    {
        $this->serveIdCache($family, sfw: [1, 2, 3]);
        $this->serve(array_combine(
            array_map(fn (int $id) => self::APP_URL."/v4/{$family}/{$id}", [1, 2, 3]),
            ['{}', '{}', '{}'],
        ));
        Storage::put($save, '1');

        $output = $this->index($command, $arguments, ['--resume' => true]);

        $this->assertStringContainsString('Resuming from index: 1', $output);
        $this->assertSame(["/v4/{$family}/2", "/v4/{$family}/3"], $this->requestedPaths());
    }

    #[DataProvider('indexers')]
    public function test_entries_the_api_could_not_fetch_are_recorded_as_failed_but_a_missing_entry_is_not(string $command, array $arguments, string $family, string $save, string $failed, string $idList): void
    {
        $this->serveIdCache($family, sfw: [1, 2, 3, 4]);
        $this->serve([
            // 1 is not served at all: the request itself fails
            self::APP_URL."/v4/{$family}/2" => ['status' => 500, 'type' => 'BadResponseException', 'error' => 'upstream is down'],
            self::APP_URL."/v4/{$family}/3" => ['status' => 404, 'type' => 'BadResponseException', 'error' => 'Resource does not exist'],
            self::APP_URL."/v4/{$family}/4" => '{"data": {}}',
        ]);

        $output = $this->index($command, $arguments, ['--delay' => 5]);

        $this->assertSame([1, 2], json_decode(Storage::get($failed)), 'a 404 is an anime that no longer exists, not a failure');
        $this->assertStringContainsString('[SKIPPED] Failed to fetch', $output);
        $this->assertStringContainsString('upstream is down', $output);
        $this->assertStringContainsString('2 entries failed', $output);
        $this->assertStringContainsString('2 entries indexed or updated', $output, 'a failed entry is not reported as indexed');
        // an entry whose request blew up is not waited for; the answered ones are
        $this->assertSame([5, 5, 5], SleepLog::$calls);
    }

    #[DataProvider('indexers')]
    public function test_failed_runs_only_the_entries_that_failed_last_time_without_reading_the_cache(string $command, array $arguments, string $family, string $save, string $failed, string $idList): void
    {
        Storage::put($failed, json_encode([7, 9]));
        $this->serve([self::APP_URL."/v4/{$family}/7" => '{}', self::APP_URL."/v4/{$family}/9" => '{}']);

        $this->index($command, $arguments, ['--failed' => true]);

        $this->assertSame(["/v4/{$family}/7", "/v4/{$family}/9"], $this->requestedPaths());
    }

    #[DataProvider('indexers')]
    public function test_failed_with_nothing_failed_before_does_nothing(string $command, array $arguments, string $family, string $save, string $failed, string $idList): void
    {
        $output = $this->index($command, $arguments, ['--failed' => true]);

        $this->assertSame([], $this->requestedPaths());
        $this->assertStringContainsString('0 entries available', $output);
    }

    public function test_items_of_a_family_the_cache_does_not_know_have_no_entries_to_index(): void
    {
        // the default "auto" source tries the cache first and, with none, harvests the database, which only knows anime and manga
        [$code, $output] = $this->runCommand('indexer:items', ['family' => 'people', '--delay' => 0]);

        $this->assertSame(0, $code);
        $this->assertStringContainsString('No purarue cache found', $output);
        $this->assertStringContainsString('0 entries available', $output);
        $this->assertSame([], $this->requestedPaths());
    }

    public function test_items_auto_source_uses_the_cache_when_it_has_entries(): void
    {
        $this->serveIdCache('character', sfw: [5], nsfw: [4]);
        $this->serve([self::APP_URL.'/v4/character/4' => '{}', self::APP_URL.'/v4/character/5' => '{}']);

        $output = $this->index('indexer:items', ['family' => 'character']);

        $this->assertStringContainsString('Found 2 IDs from purarue cache', $output);
        $this->assertSame(['/v4/character/4', '/v4/character/5'], $this->requestedPaths());
    }
}
