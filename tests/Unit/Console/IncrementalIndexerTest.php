<?php

namespace Tests\Unit\Console;

use Illuminate\Support\Facades\Storage;
use Tests\Concerns\UsesFakeIndexerRemote;
use Tests\Support\FakeHttpsStream;
use Tests\Support\SleepLog;
use Tests\TestCase;

/**
 * `indexer:incremental {mediaType*}`: asks this app's REST API only for the ids of the remote MAL id cache that were not
 * there the last time (the whole cache the first time), and keeps a state file, a progress file and a failed file.
 */
final class IncrementalIndexerTest extends TestCase
{
    use UsesFakeIndexerRemote;

    private function serveEntries(string $type, array $ids): void
    {
        $this->serve(array_combine(
            array_map(fn (int $id) => self::APP_URL."/v4/{$type}/{$id}", $ids),
            array_fill(0, count($ids), '{}'),
        ));
    }

    private function index(array $arguments, array $options = []): string
    {
        [$code, $output] = $this->runCommand('indexer:incremental', $arguments + $options + ['--delay' => 1]);
        $this->assertSame(0, $code, $output);

        return $output;
    }

    public function test_the_first_run_fetches_every_id_of_the_cache_sfw_first_and_remembers_the_cache(): void
    {
        $this->serveIdCache('anime', sfw: [1, 2], nsfw: [3]);
        $this->serveEntries('anime', [1, 2, 3]);

        $output = $this->index(['mediaType' => ['anime']]);

        $this->assertSame(['/v4/anime/1', '/v4/anime/2', '/v4/anime/3'], $this->requestedPaths());
        $this->assertStringContainsString('3 anime entries available', $output);
        $this->assertStringContainsString('3 entries indexed or updated', $output);
        $this->assertSame(['sfw' => [1, 2], 'nsfw' => [3]], json_decode(Storage::get('indexer/incremental/anime.json'), true));
        Storage::assertMissing('indexer/incremental/anime.json.tmp');
        Storage::assertMissing('indexer/incremental/anime_resume.save');
    }

    public function test_a_later_run_fetches_only_the_ids_that_are_new_and_ignores_the_removed_ones(): void
    {
        Storage::put('indexer/incremental/anime.json', json_encode(['sfw' => [1, 2, 3], 'nsfw' => [10]]));
        // 2 was removed from the cache, 4 and 11 are new
        $this->serveIdCache('anime', sfw: [1, 3, 4], nsfw: [10, 11]);
        $this->serveEntries('anime', [4, 11]);

        $this->index(['mediaType' => ['anime']]);

        $this->assertSame(['/v4/anime/4', '/v4/anime/11'], $this->requestedPaths());
        $this->assertSame([1, 3, 4], json_decode(Storage::get('indexer/incremental/anime.json'), true)['sfw']);
    }

    public function test_an_unchanged_cache_fetches_nothing(): void
    {
        $state = json_encode(['sfw' => [1], 'nsfw' => []]);
        Storage::put('indexer/incremental/anime.json', $state);
        $this->serve([self::ID_CACHE.'/anime_cache.json' => $state]);

        $this->index(['mediaType' => ['anime']]);

        $this->assertSame([], $this->requestedPaths());
    }

    public function test_several_media_types_are_indexed_one_after_the_other(): void
    {
        $this->serveIdCache('anime', sfw: [1]);
        $this->serveIdCache('manga', sfw: [2]);
        $this->serveEntries('anime', [1]);
        $this->serveEntries('manga', [2]);

        $this->index(['mediaType' => ['anime', 'manga']]);

        $this->assertSame(['/v4/anime/1', '/v4/manga/2'], $this->requestedPaths());
    }

    public function test_the_delay_is_slept_between_requests_but_not_after_the_last_one(): void
    {
        $this->serveIdCache('anime', sfw: [1, 2, 3]);
        $this->serveEntries('anime', [1, 2, 3]);

        $this->index(['mediaType' => ['anime']], ['--delay' => 4]);

        $this->assertSame([4, 4], SleepLog::$calls);
    }

    public function test_entries_the_api_could_not_fetch_are_recorded_as_failed_but_a_missing_entry_is_not(): void
    {
        $this->serveIdCache('anime', sfw: [1, 2, 3, 4]);
        $this->serve([
            // 1 is not served at all: the request itself fails
            self::APP_URL.'/v4/anime/2' => ['status' => 500, 'error' => 'upstream is down'],
            self::APP_URL.'/v4/anime/3' => ['status' => 404, 'error' => 'Resource does not exist'],
            self::APP_URL.'/v4/anime/4' => '{"data": {}}',
        ]);

        $output = $this->index(['mediaType' => ['anime']]);

        $this->assertSame([1, 2], json_decode(Storage::get('indexer/incremental/anime_failed.json')));
        $this->assertStringContainsString('upstream is down', $output);
        $this->assertStringContainsString('2 entries indexed or updated', $output);
        $this->assertStringContainsString('2 entries failed', $output);
    }

    public function test_failed_retries_only_the_failed_entries_and_clears_the_list_when_they_all_work(): void
    {
        Storage::put('indexer/incremental/anime_failed.json', json_encode([7, 9]));
        $this->serveEntries('anime', [7, 9]);

        $this->index(['mediaType' => ['anime']], ['--failed' => true]);

        $this->assertSame(['/v4/anime/7', '/v4/anime/9'], $this->requestedPaths(), 'the id cache is not even read');
        Storage::assertMissing('indexer/incremental/anime_failed.json');
        Storage::assertMissing('indexer/incremental/anime.json');
    }

    public function test_failed_keeps_the_entries_that_fail_again(): void
    {
        Storage::put('indexer/incremental/anime_failed.json', json_encode([7, 9]));
        $this->serveEntries('anime', [9]);

        $this->index(['mediaType' => ['anime']], ['--failed' => true]);

        $this->assertSame([7], json_decode(Storage::get('indexer/incremental/anime_failed.json')));
    }

    public function test_failed_with_nothing_failed_before_does_nothing(): void
    {
        $output = $this->index(['mediaType' => ['anime']], ['--failed' => true]);

        $this->assertSame([], $this->requestedPaths());
        $this->assertStringContainsString('No failed anime entries', $output);
    }

    public function test_resume_continues_from_the_last_finished_position_and_keeps_the_failed_ones(): void
    {
        $this->serveIdCache('anime', sfw: [1, 2, 3, 4]);
        $this->serveEntries('anime', [3, 4]);
        Storage::put('indexer/incremental/anime_resume.save', 2);
        Storage::put('indexer/incremental/anime_failed.json', json_encode([1]));

        $output = $this->index(['mediaType' => ['anime']], ['--resume' => true]);

        $this->assertStringContainsString('Resuming from index: 2', $output);
        $this->assertSame(['/v4/anime/3', '/v4/anime/4'], $this->requestedPaths());
        $this->assertSame([1], json_decode(Storage::get('indexer/incremental/anime_failed.json')));
    }

    public function test_a_resume_position_that_is_past_the_end_starts_over(): void
    {
        $this->serveIdCache('anime', sfw: [1, 2]);
        $this->serveEntries('anime', [1, 2]);
        Storage::put('indexer/incremental/anime_resume.save', 50);

        $output = $this->index(['mediaType' => ['anime']], ['--resume' => true]);

        $this->assertStringContainsString('Invalid index; set back to 0', $output);
        $this->assertSame(['/v4/anime/1', '/v4/anime/2'], $this->requestedPaths());
    }

    public function test_without_resume_the_saved_position_is_ignored(): void
    {
        $this->serveIdCache('anime', sfw: [1, 2]);
        $this->serveEntries('anime', [1, 2]);
        Storage::put('indexer/incremental/anime_resume.save', 1);

        $this->index(['mediaType' => ['anime']]);

        $this->assertSame(['/v4/anime/1', '/v4/anime/2'], $this->requestedPaths());
    }

    public function test_resume_and_failed_cannot_be_combined(): void
    {
        [$code, $output] = $this->runCommand('indexer:incremental', ['mediaType' => ['anime'], '--resume' => true, '--failed' => true]);

        $this->assertSame(1, $code);
        $this->assertStringContainsString('cannot be used together', $output);
        $this->assertSame([], FakeHttpsStream::$requested);
    }

    public function test_a_media_type_that_is_neither_anime_nor_manga_is_refused_before_anything_is_fetched(): void
    {
        [$code, $output] = $this->runCommand('indexer:incremental', ['mediaType' => ['anime', 'people']]);

        $this->assertSame(1, $code);
        $this->assertStringContainsString('mediaType.1', $output);
        $this->assertSame([], FakeHttpsStream::$requested);
    }

    public function test_a_non_positive_delay_is_refused_before_anything_is_fetched(): void
    {
        $this->serveIdCache('anime', sfw: [1]);

        [$code, $output] = $this->runCommand('indexer:incremental', ['mediaType' => ['anime'], '--delay' => 0]);

        $this->assertSame(1, $code);
        $this->assertStringContainsString('"delay"', $output);
        $this->assertSame([], $this->requestedPaths());
    }
}
