<?php

namespace Tests\Unit\Console;

use Illuminate\Support\Facades\Storage;
use Jikan\Exception\BadResponseException;
use Jikan\Model\Common\AnimeCard;
use Jikan\Model\Producer\ProducerList;
use Jikan\Model\Producer\ProducerListItem;
use Jikan\Model\Schedule\Schedule;
use Jikan\Model\Seasonal\Seasonal;
use Jikan\Model\Seasonal\SeasonalAnime;
use Jikan\MyAnimeList\MalClient;
use Tests\Concerns\UsesFakeIndexerRemote;
use Tests\Concerns\UsesFakeMyAnimeList;
use Tests\Support\SleepLog;
use Tests\TestCase;

/**
 * The indexers that start from a MyAnimeList page rather than from the id cache: `indexer:producers` (the list of
 * producers), `indexer:anime-schedule` (what is airing this week) and `indexer:anime-current-season`. Each then asks this
 * app's REST API for every entry, which is what refreshes it in the database.
 */
final class MalDrivenIndexersTest extends TestCase
{
    use UsesFakeIndexerRemote;
    use UsesFakeMyAnimeList;

    private function givenMalAnswers(string $method, mixed $answer): void
    {
        $client = \Mockery::mock(MalClient::class);
        $expectation = $client->shouldReceive($method)->once();
        $answer instanceof \Throwable ? $expectation->andThrow($answer) : $expectation->andReturn($answer);
        $this->app->instance('JikanParser', $client);
    }

    private function producers(int ...$ids): ProducerList
    {
        return $this->jikanModel(ProducerList::class, ['producers' => array_map(
            fn (int $id) => $this->jikanModel(ProducerListItem::class, ['malId' => $id, 'name' => "Producer {$id}", 'url' => "https://example.test/producer/{$id}", 'count' => 1]),
            $ids,
        )]);
    }

    private function card(string $class, int $id, string $title): AnimeCard
    {
        return $this->jikanModel($class, ['malId' => $id, 'url' => "https://example.test/anime/{$id}", 'title' => $title, 'images' => null, 'synopsis' => null, 'type' => null,
            'airingStart' => null, 'episodes' => null, 'members' => null, 'genres' => [], 'explicitGenres' => [], 'themes' => [], 'demographics' => []]);
    }

    public function test_producers_are_indexed_by_asking_the_api_for_each_one_of_the_mal_list(): void
    {
        $this->givenMalAnswers('getProducers', $this->producers(11, 22, 33));
        $this->serve(array_combine(array_map(fn (int $id) => self::APP_URL."/v4/producers/{$id}", [11, 22, 33]), ['{}', '{}', '{}']));

        [$code, $output] = $this->runCommand('indexer:producers', ['--delay' => 4]);

        $this->assertSame(0, $code);
        $this->assertSame(['/v4/producers/11', '/v4/producers/22', '/v4/producers/33'], $this->requestedPaths());
        $this->assertSame([4, 4, 4], SleepLog::$calls);
        $this->assertSame([11, 22, 33], json_decode(Storage::get('indexer/producers_mal_id.json')));
        Storage::assertMissing('indexer/indexer_producers.save');
        $this->assertStringContainsString('3 entries available', $output);
    }

    public function test_producers_reverse_and_index_work(): void
    {
        $this->givenMalAnswers('getProducers', $this->producers(1, 2, 3));
        $this->serve(array_combine(array_map(fn (int $id) => self::APP_URL."/v4/producers/{$id}", [1, 2, 3]), ['{}', '{}', '{}']));

        $this->runCommand('indexer:producers', ['--delay' => 0, '--reverse' => true, '--index' => 1]);

        $this->assertSame(['/v4/producers/2', '/v4/producers/1'], $this->requestedPaths());
    }

    public function test_producers_record_the_ones_the_api_failed_on(): void
    {
        $this->givenMalAnswers('getProducers', $this->producers(1, 2));
        $this->serve([self::APP_URL.'/v4/producers/2' => ['status' => 500, 'error' => 'upstream is down']]);

        [, $output] = $this->runCommand('indexer:producers', ['--delay' => 0]);

        $this->assertSame([1, 2], json_decode(Storage::get('indexer/indexer_producers.failed')));
        $this->assertStringContainsString('2 entries failed', $output);
        $this->assertStringContainsString('0 entries indexed or updated', $output, 'a failed entry is not reported as indexed');
    }

    public function test_producers_failed_runs_only_the_ones_that_failed_last_time_without_listing_them_again(): void
    {
        $client = \Mockery::mock(MalClient::class);
        $client->shouldNotReceive('getProducers');
        $this->app->instance('JikanParser', $client);
        Storage::put('indexer/indexer_producers.failed', json_encode([7, 9]));
        $this->serve([self::APP_URL.'/v4/producers/7' => '{}', self::APP_URL.'/v4/producers/9' => '{}']);

        [$code, $output] = $this->runCommand('indexer:producers', ['--delay' => 0, '--failed' => true]);

        $this->assertSame(0, $code);
        $this->assertSame(['/v4/producers/7', '/v4/producers/9'], $this->requestedPaths());
        $this->assertStringContainsString('2 entries indexed or updated', $output);
    }

    public function test_producers_failed_with_nothing_failed_before_does_nothing(): void
    {
        $client = \Mockery::mock(MalClient::class);
        $client->shouldNotReceive('getProducers');
        $this->app->instance('JikanParser', $client);

        [$code, $output] = $this->runCommand('indexer:producers', ['--delay' => 0, '--failed' => true]);

        $this->assertSame(0, $code);
        $this->assertSame([], $this->requestedPaths());
        $this->assertStringContainsString('0 entries available', $output);
    }

    public function test_a_mal_failure_while_listing_the_producers_aborts_the_command_before_fetching_anything(): void
    {
        $this->givenMalAnswers('getProducers', new BadResponseException('down', 503));

        try {
            $this->runCommand('indexer:producers', ['--delay' => 0]);
            $this->fail('the MAL error is not caught by the command');
        } catch (BadResponseException $e) {
            $this->assertSame(503, $e->getCode());
        }
        $this->assertSame([], $this->requestedPaths());
    }

    public function test_the_schedule_is_refreshed_entry_by_entry_with_a_three_second_pause_each(): void
    {
        $schedule = new Schedule;
        $schedule->monday = [$this->card(AnimeCard::class, 5, 'Five')];
        $schedule->sunday = [$this->card(AnimeCard::class, 6, 'Six'), $this->card(AnimeCard::class, 7, 'Seven')];
        $this->givenMalAnswers('getSchedule', $schedule);
        $this->serve(array_combine(array_map(fn (int $id) => self::APP_URL."/v4/anime/{$id}", [5, 6, 7]), ['{}', '{}', '{}']));

        [$code, $output] = $this->runCommand('indexer:anime-schedule');

        $this->assertSame(0, $code);
        $this->assertSame(['/v4/anime/5', '/v4/anime/6', '/v4/anime/7'], $this->requestedPaths());
        $this->assertSame([3, 3, 3], SleepLog::$calls);
        $this->assertStringContainsString('Anime currently airing: 3 entries', $output);
    }

    public function test_a_failed_fetch_of_the_schedule_is_skipped_and_the_rest_is_still_refreshed(): void
    {
        $schedule = new Schedule;
        $schedule->monday = [$this->card(AnimeCard::class, 5, 'Five'), $this->card(AnimeCard::class, 6, 'Six'), $this->card(AnimeCard::class, 7, 'Seven')];
        $this->givenMalAnswers('getSchedule', $schedule);
        // 6 is not served: its request fails
        $this->serve([self::APP_URL.'/v4/anime/5' => '{}', self::APP_URL.'/v4/anime/7' => '{}']);

        [$code, $output] = $this->runCommand('indexer:anime-schedule');

        $this->assertSame(0, $code);
        $this->assertSame(['/v4/anime/5', '/v4/anime/6', '/v4/anime/7'], $this->requestedPaths());
        $this->assertStringContainsString('[SKIPPED] Failed to fetch https://desu.test/v4/anime/6', $output);
        $this->assertStringContainsString('1 entries failed', $output);
    }

    public function test_an_empty_schedule_fetches_nothing(): void
    {
        $this->givenMalAnswers('getSchedule', new Schedule);

        [, $output] = $this->runCommand('indexer:anime-schedule');

        $this->assertSame([], $this->requestedPaths());
        $this->assertSame([], SleepLog::$calls);
        $this->assertStringContainsString('Anime currently airing: 0 entries', $output);
    }

    public function test_the_current_season_is_refreshed_entry_by_entry_with_a_three_second_pause_each(): void
    {
        $season = new Seasonal;
        $season->anime = [$this->card(SeasonalAnime::class, 8, 'Eight'), $this->card(SeasonalAnime::class, 9, 'Nine')];
        $this->givenMalAnswers('getSeasonal', $season);
        $this->serve([self::APP_URL.'/v4/anime/8' => '{}', self::APP_URL.'/v4/anime/9' => '{}']);

        [$code, $output] = $this->runCommand('indexer:anime-current-season');

        $this->assertSame(0, $code);
        $this->assertSame(['/v4/anime/8', '/v4/anime/9'], $this->requestedPaths());
        $this->assertSame([3, 3], SleepLog::$calls);
        $this->assertStringContainsString('Anime in current season: 2 entries', $output);
        $this->assertStringContainsString('[8 - Eight]', $output);
    }

    public function test_a_failed_fetch_of_the_current_season_is_skipped_and_the_rest_is_still_refreshed(): void
    {
        $season = new Seasonal;
        $season->anime = [$this->card(SeasonalAnime::class, 8, 'Eight'), $this->card(SeasonalAnime::class, 9, 'Nine')];
        $this->givenMalAnswers('getSeasonal', $season);
        $this->serve([self::APP_URL.'/v4/anime/9' => '{}']);

        [$code, $output] = $this->runCommand('indexer:anime-current-season');

        $this->assertSame(0, $code);
        $this->assertSame(['/v4/anime/8', '/v4/anime/9'], $this->requestedPaths());
        $this->assertStringContainsString('[SKIPPED] Failed to fetch https://desu.test/v4/anime/8', $output);
        $this->assertStringContainsString('1 entries failed', $output);
    }

    public function test_an_empty_current_season_fetches_nothing(): void
    {
        $this->givenMalAnswers('getSeasonal', new Seasonal);

        [, $output] = $this->runCommand('indexer:anime-current-season');

        $this->assertSame([], $this->requestedPaths());
        $this->assertStringContainsString('Anime in current season: 0 entries', $output);
    }
}
