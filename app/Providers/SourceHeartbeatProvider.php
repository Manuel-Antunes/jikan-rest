<?php

namespace App\Providers;

use App\Events\SourceHeartbeatEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use MongoDB\Collection;
use MongoDB\Database;
use MongoDB\Laravel\Connection;

/**
 * MyAnimeList availability: heartbeat events live in the MongoDB `failovers` collection and the failover lock and
 * last-downtime markers in `failovers_meta` (one document per key), so every instance (and a read-only serverless
 * filesystem) sees the same state. The listener is auto-discovered from app/Listeners.
 */
class SourceHeartbeatProvider extends ServiceProvider
{
    const BAD_HEALTH_STATUSES = [403, 500, 501, 502, 503, 504, 505];

    public static function isFailoverEnabled(): bool
    {
        return self::meta()->countDocuments(['_id' => 'lock'], ['limit' => 1]) > 0;
    }

    public static function getFailoverLockTimestamp(): int
    {
        return self::metaTimestamp('lock');
    }

    public static function getLastDowntime(): int
    {
        return self::metaTimestamp('last_downtime');
    }

    public static function setFailoverLock(int $timestamp): void
    {
        self::setMeta('lock', $timestamp);
    }

    public static function setLastDowntime(int $timestamp): void
    {
        self::setMeta('last_downtime', $timestamp);
    }

    public static function clearFailoverLock(): void
    {
        self::meta()->deleteOne(['_id' => 'lock']);
    }

    /** Insert one event, and drop the ones that fell out of the recency window so the collection stays small. */
    public static function recordEvent(int $status, int $health): void
    {
        self::events()->insertOne(['timestamp' => time(), 'status' => $status, 'health' => $health]);
        self::events()->deleteMany(['timestamp' => ['$lt' => time() - self::range()]]);
    }

    public static function clearEvents(): void
    {
        self::events()->deleteMany([]);
    }

    /**
     * The newest events within the recency window, capped at SOURCE_BAD_HEALTH_MAX_STORE.
     *
     * @return list<array{timestamp: int, status: int, health: int}>
     */
    public static function getRecentEvents(): array
    {
        $cursor = self::events()->find(
            ['timestamp' => ['$gte' => time() - self::range()]],
            ['sort' => ['_id' => -1], 'limit' => (int) config('jikan.source_bad_health_max_store') ?: 50],
        );

        $events = [];
        foreach ($cursor as $doc) {
            $events[] = ['timestamp' => (int) $doc['timestamp'], 'status' => (int) $doc['status'], 'health' => (int) $doc['health']];
        }

        return $events;
    }

    /** The share of good events in the window (0.0 with no events at all). */
    public static function getHeartbeatScore(): float
    {
        $events = self::getRecentEvents();
        $good = count(array_filter($events, fn (array $e): bool => $e['health'] === SourceHeartbeatEvent::GOOD_HEALTH));

        return $good / max(count($events), 1);
    }

    public static function getHeartbeatStatus(): string
    {
        $score = self::getHeartbeatScore();

        if ($score > 0.5 && $score < config('jikan.source_good_health_score')) {
            return 'LEARNING';
        }

        if ($score <= 0.5) {
            return 'UNHEALTHY';
        }

        return 'HEALTHY';
    }

    // the config keys have no default (null when the env var is unset): fall back so an unset var cannot empty the window
    private static function range(): int
    {
        return (int) config('jikan.source_bad_health_range') ?: 30;
    }

    private static function metaTimestamp(string $key): int
    {
        return (int) (self::meta()->findOne(['_id' => $key])['timestamp'] ?? 0);
    }

    private static function setMeta(string $key, int $timestamp): void
    {
        self::meta()->updateOne(['_id' => $key], ['$set' => ['timestamp' => $timestamp]], ['upsert' => true]);
    }

    private static function events(): Collection
    {
        return self::database()->selectCollection('failovers');
    }

    private static function meta(): Collection
    {
        return self::database()->selectCollection('failovers_meta');
    }

    private static function database(): Database
    {
        /** @var Connection $connection */
        $connection = DB::connection('mongodb');

        return $connection->getDatabase();
    }
}
