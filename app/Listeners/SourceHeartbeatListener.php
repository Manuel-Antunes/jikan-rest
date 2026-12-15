<?php

namespace App\Listeners;

use App\Events\SourceHeartbeatEvent;
use App\Providers\SourceHeartbeatProvider;
use Illuminate\Support\Facades\Log;

/**
 * Records source-health heartbeats and flips the failover lock. The middleware fires a good event on every request, so
 * good events (and the MongoDB round trips they cost) are debounced to one per SOURCE_HEARTBEAT_INTERVAL per PHP process.
 * Bad events are never debounced: the good event of the same request would otherwise swallow them.
 */
class SourceHeartbeatListener
{
    // shortcut: per process, so N serverless instances record up to N events per interval; upgrade to a shared-store lock if that matters
    private static float $lastRecordAt = 0.0;

    public static function resetDebounce(): void
    {
        self::$lastRecordAt = 0.0;
    }

    public function handle(SourceHeartbeatEvent $event): void
    {
        if ($event->health === SourceHeartbeatEvent::GOOD_HEALTH) {
            $now = microtime(true);
            if ($now - self::$lastRecordAt < (float) config('jikan.source_heartbeat_interval')) {
                return;
            }
            self::$lastRecordAt = $now;
        }

        SourceHeartbeatProvider::recordEvent($event->status, $event->health);
        $score = SourceHeartbeatProvider::getHeartbeatScore();

        if (SourceHeartbeatProvider::isFailoverEnabled()) {
            // the lock is rechecked once SOURCE_BAD_HEALTH_RECHECK seconds old: lift it when MyAnimeList is back
            $recheck = (int) config('jikan.source_bad_health_recheck') ?: 10;
            if (time() > SourceHeartbeatProvider::getFailoverLockTimestamp() + $recheck
                && $score >= ((float) config('jikan.source_good_health_score') ?: 0.9)) {
                SourceHeartbeatProvider::clearFailoverLock();
                SourceHeartbeatProvider::clearEvents();
                Log::debug('Source failover disabled', ['score' => $score]);
            }

            return;
        }

        if (count(SourceHeartbeatProvider::getRecentEvents()) >= (int) config('jikan.source_bad_health_threshold') && $score <= 0.25) {
            SourceHeartbeatProvider::setFailoverLock(time());
            SourceHeartbeatProvider::setLastDowntime(time());
            Log::warning('Source failover enabled', ['score' => $score]);
        }
    }
}
