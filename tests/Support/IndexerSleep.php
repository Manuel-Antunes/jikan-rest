<?php

namespace Tests\Support {
    /** What the indexer commands asked to sleep, instead of sleeping. */
    final class SleepLog
    {
        /** @var int[] seconds */
        public static array $calls = [];

        /** @var (callable(int): void)|null called with the seconds on each sleep, to look at the state mid-run */
        public static $onSleep = null;

        public static function reset(): void
        {
            self::$calls = [];
            self::$onSleep = null;
        }
    }
}

namespace App\Console\Commands\Indexer {
    use Tests\Support\SleepLog;

    /**
     * Shadows the global sleep() for the indexer commands (PHP resolves an unqualified function call in the
     * caller's namespace first), so a `--delay` is recorded and never waited for.
     */
    function sleep(int $seconds): int
    {
        SleepLog::$calls[] = $seconds;
        if (SleepLog::$onSleep !== null) {
            (SleepLog::$onSleep)($seconds);
        }

        return 0;
    }
}
