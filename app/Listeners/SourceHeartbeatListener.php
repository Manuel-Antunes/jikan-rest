<?php

namespace App\Listeners;

use App\Events\SourceHeartbeatEvent;
use App\Providers\SourceHeartbeatProvider;
use Illuminate\Support\Facades\Storage;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;

class SourceHeartbeatListener
{

    private Logger $logger;
    private ?int $lastWriteTimestamp = null;
    private const HEARTBEAT_INTERVAL = 1;

    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        $this->logger = new Logger('source-health-monitor');
        $this->logger->pushHandler(new StreamHandler(storage_path().'/logs/source-health-monitor.log', env('APP_DEBUG') ? Logger::DEBUG : Logger::WARNING));
    }

    /**
     * Handle the event.
     *
     * @param  SourceHeartbeatEvent  $event
     * @return void
     */
    public function handle(SourceHeartbeatEvent $event)
    {
        if (SourceHeartbeatProvider::isFailoverEnabled()) {
            $lastFailoverLockTimestamp = $this->getLastFailoverLockTimestamp();

            if (env('APP_DEBUG', false)) {
                $this->logger->debug('Failover is RUNNING');
            }

            // Disable failover if it has expired
            if (time() > ($lastFailoverLockTimestamp + env('SOURCE_BAD_HEALTH_RECHECK'))) {
                // Disable failover if successful requests score
                $this->attemptDisableFailover();
            }
        }

        // Debounce: only write to storage at most once per interval (1 second)
        $now = time();
        if ($now - $this->lastWriteTimestamp >= self::HEARTBEAT_INTERVAL) {
            $this->lastWriteTimestamp = $now;
            $this->insertFail($event);
        }
    }

    private function insertFail(SourceHeartbeatEvent $event) : int
    {
        $fails = $this->getRecentFails();
        $fails[] = [time(), $event->status, $event->health];

        $failsJson = json_encode($fails);
        Storage::put('failovers.json', $failsJson);

        return count($fails);
    }

    private function getLastFailoverLockTimestamp(): int
    {
        try {
            return Storage::lastModified('source_failover.lock');
        } catch (\Exception $e) {
            return 0;
        }
    }

    private function getRecentFails()
    {
        try {
            $failsJson = Storage::get('failovers.json');
            $fails = json_decode($failsJson, true);
        } catch (\Exception $e) {
        }

        $fails = $fails ?? [];

        // remove any fails greater than SOURCE_BAD_HEALTH_RANGE
        foreach ($fails as $fail) {

            if (!isset($fail[0])) {
                unset($fail);
                continue;
            }

            if ($fail[0] >= (time()-env('SOURCE_BAD_HEALTH_RANGE'))) {
                unset($fail);
            }
        }

        // slice
        if (count($fails) > env('SOURCE_BAD_HEALTH_MAX_STORE')) {
            $fails = array_slice($fails, 0 - env('SOURCE_BAD_HEALTH_MAX_STORE'));
        }

        return $fails;
    }

    private function getSuccessfulRequestsScore() : float
    {
        $fails = $this->getRecentFails();
        $score = 0;
        $totalFails = count($fails) - 1;

        foreach ($fails as $fail) {
            if ((int) $fail[2] === SourceHeartbeatEvent::GOOD_HEALTH) {
                $score++;
            }
        }

        $scored = $score / max($totalFails, 1);

        return $scored;
    }
}