<?php

namespace Tests\Integration;

use App\Events\SourceHeartbeatEvent;
use App\Listeners\SourceHeartbeatListener;
use App\Providers\SourceHeartbeatProvider;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SourceHeartbeatTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'jikan.source_bad_health_range' => 30,
            'jikan.source_bad_health_max_store' => 50,
            'jikan.source_bad_health_recheck' => 10,
            'jikan.source_bad_health_threshold' => 4,
            'jikan.source_good_health_score' => 0.9,
            'jikan.source_heartbeat_interval' => 0,
        ]);
        SourceHeartbeatListener::resetDebounce();
        $this->wipe();
    }

    protected function tearDown(): void
    {
        $this->wipe();
        parent::tearDown();
    }

    private function wipe(): void
    {
        foreach (['failovers', 'failovers_meta'] as $name) {
            DB::connection('mongodb')->getDatabase()->selectCollection($name)->deleteMany([]);
        }
    }

    private function record(int $times, int $health, int $status = 200): void
    {
        for ($i = 0; $i < $times; $i++) {
            SourceHeartbeatProvider::recordEvent($status, $health);
        }
    }

    private function dispatch(int $health, int $status = 200): void
    {
        (new SourceHeartbeatListener)->handle(new SourceHeartbeatEvent($health, $status));
    }

    public function test_score_is_the_share_of_good_events_and_zero_with_none(): void
    {
        $this->assertSame(0.0, SourceHeartbeatProvider::getHeartbeatScore());

        $this->record(3, SourceHeartbeatEvent::GOOD_HEALTH);
        $this->record(1, SourceHeartbeatEvent::BAD_HEALTH, 503);

        $this->assertSame(0.75, SourceHeartbeatProvider::getHeartbeatScore());
        $this->assertCount(4, SourceHeartbeatProvider::getRecentEvents());
    }

    public function test_status_follows_the_score(): void
    {
        $this->assertSame('UNHEALTHY', SourceHeartbeatProvider::getHeartbeatStatus());

        $this->record(5, SourceHeartbeatEvent::GOOD_HEALTH);
        $this->record(3, SourceHeartbeatEvent::BAD_HEALTH, 503);
        $this->assertSame('LEARNING', SourceHeartbeatProvider::getHeartbeatStatus());

        $this->wipe();
        $this->record(3, SourceHeartbeatEvent::GOOD_HEALTH);
        $this->assertSame('HEALTHY', SourceHeartbeatProvider::getHeartbeatStatus());
    }

    public function test_events_outside_the_window_are_dropped_and_the_sample_is_capped(): void
    {
        $events = DB::connection('mongodb')->getDatabase()->selectCollection('failovers');
        $events->insertOne(['timestamp' => time() - 100, 'status' => 503, 'health' => SourceHeartbeatEvent::BAD_HEALTH]);
        $this->assertSame([], SourceHeartbeatProvider::getRecentEvents());

        config(['jikan.source_bad_health_max_store' => 3]);
        $this->record(5, SourceHeartbeatEvent::GOOD_HEALTH);
        $this->assertCount(3, SourceHeartbeatProvider::getRecentEvents());
        // recording also removes what fell out of the window
        $this->assertSame(5, $events->countDocuments());
    }

    public function test_failover_lock_and_last_downtime_round_trip(): void
    {
        $this->assertFalse(SourceHeartbeatProvider::isFailoverEnabled());
        $this->assertSame(0, SourceHeartbeatProvider::getLastDowntime());
        $this->assertSame(0, SourceHeartbeatProvider::getFailoverLockTimestamp());

        SourceHeartbeatProvider::setFailoverLock(123);
        SourceHeartbeatProvider::setLastDowntime(456);
        SourceHeartbeatProvider::setFailoverLock(124);

        $this->assertTrue(SourceHeartbeatProvider::isFailoverEnabled());
        $this->assertSame(124, SourceHeartbeatProvider::getFailoverLockTimestamp());
        $this->assertSame(456, SourceHeartbeatProvider::getLastDowntime());

        SourceHeartbeatProvider::clearFailoverLock();
        $this->assertFalse(SourceHeartbeatProvider::isFailoverEnabled());
        $this->assertSame(456, SourceHeartbeatProvider::getLastDowntime());
    }

    public function test_dispatched_events_reach_the_listener_exactly_once(): void
    {
        event(new SourceHeartbeatEvent(SourceHeartbeatEvent::BAD_HEALTH, 503));

        $this->assertCount(1, SourceHeartbeatProvider::getRecentEvents());
    }

    public function test_good_events_are_debounced_but_bad_events_are_not(): void
    {
        config(['jikan.source_heartbeat_interval' => 60]);

        $this->dispatch(SourceHeartbeatEvent::GOOD_HEALTH);
        $this->dispatch(SourceHeartbeatEvent::GOOD_HEALTH);
        $this->assertCount(1, SourceHeartbeatProvider::getRecentEvents());

        $this->dispatch(SourceHeartbeatEvent::BAD_HEALTH, 503);
        $this->dispatch(SourceHeartbeatEvent::BAD_HEALTH, 503);
        $this->assertCount(3, SourceHeartbeatProvider::getRecentEvents());
    }

    public function test_failover_needs_the_threshold_and_a_low_score(): void
    {
        $this->record(2, SourceHeartbeatEvent::BAD_HEALTH, 503);
        $this->dispatch(SourceHeartbeatEvent::BAD_HEALTH, 503);
        $this->assertFalse(SourceHeartbeatProvider::isFailoverEnabled(), 'below the threshold of 4 events');

        $this->record(8, SourceHeartbeatEvent::GOOD_HEALTH);
        $this->dispatch(SourceHeartbeatEvent::BAD_HEALTH, 503);
        $this->assertFalse(SourceHeartbeatProvider::isFailoverEnabled(), 'mostly good events');

        $this->wipe();
        $this->record(3, SourceHeartbeatEvent::BAD_HEALTH, 503);
        $this->dispatch(SourceHeartbeatEvent::BAD_HEALTH, 503);
        $this->assertTrue(SourceHeartbeatProvider::isFailoverEnabled());
        $this->assertEqualsWithDelta(time(), SourceHeartbeatProvider::getLastDowntime(), 2);
    }

    public function test_failover_is_lifted_only_after_the_recheck_and_once_the_score_recovered(): void
    {
        $this->record(20, SourceHeartbeatEvent::GOOD_HEALTH);

        SourceHeartbeatProvider::setFailoverLock(time());
        $this->dispatch(SourceHeartbeatEvent::GOOD_HEALTH);
        $this->assertTrue(SourceHeartbeatProvider::isFailoverEnabled(), 'the lock is younger than the recheck');

        SourceHeartbeatProvider::setFailoverLock(time() - 60);
        $this->record(30, SourceHeartbeatEvent::BAD_HEALTH, 503);
        $this->dispatch(SourceHeartbeatEvent::GOOD_HEALTH);
        $this->assertTrue(SourceHeartbeatProvider::isFailoverEnabled(), 'the score has not recovered');

        $this->wipe();
        SourceHeartbeatProvider::setFailoverLock(time() - 60);
        $this->dispatch(SourceHeartbeatEvent::GOOD_HEALTH);
        $this->assertFalse(SourceHeartbeatProvider::isFailoverEnabled());
        $this->assertSame([], SourceHeartbeatProvider::getRecentEvents(), 'lifting the failover forgets the old events');
    }
}
