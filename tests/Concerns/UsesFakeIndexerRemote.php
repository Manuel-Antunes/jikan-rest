<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FakeHttpsStream;
use Tests\Support\SleepLog;

require_once __DIR__.'/../Support/IndexerSleep.php';

/**
 * For the indexer commands: they read the remote MAL id caches and call this app's own REST API with
 * file_get_contents(), and write their bookkeeping files to the default disk, and sleep between requests.
 * Here the "network" is an in-memory array, the disk is Storage::fake() and sleep() only records.
 */
trait UsesFakeIndexerRemote
{
    protected const APP_URL = 'https://desu.test';

    protected const ID_CACHE = 'https://raw.githubusercontent.com/purarue/mal-id-cache/master/cache';

    protected function setUpUsesFakeIndexerRemote(): void
    {
        Storage::fake();
        config(['app.url' => self::APP_URL]);
        SleepLog::reset();
        FakeHttpsStream::install([]);
    }

    protected function tearDownUsesFakeIndexerRemote(): void
    {
        FakeHttpsStream::uninstall();
        SleepLog::reset();
    }

    /** @param  array<string, string|array>  $urls url => body (an array is sent as JSON) */
    protected function serve(array $urls): void
    {
        foreach ($urls as $url => $body) {
            FakeHttpsStream::$served[$url] = is_array($body) ? json_encode($body) : $body;
        }
    }

    protected function serveIdCache(string $mediaType, array $sfw, array $nsfw = []): void
    {
        $this->serve([self::ID_CACHE."/{$mediaType}_cache.json" => ['sfw' => $sfw, 'nsfw' => $nsfw]]);
    }

    /** @return string[] the urls asked for, minus the id cache */
    protected function requestedPaths(): array
    {
        return array_values(array_map(
            fn (string $url) => str_replace(self::APP_URL, '', $url),
            array_filter(FakeHttpsStream::$requested, fn (string $url) => str_starts_with($url, self::APP_URL)),
        ));
    }

    /**
     * Runs a command. The commands write with echo as well as through the console output, so both are collected.
     *
     * @return array{int, string} exit code, output
     */
    protected function runCommand(string $command, array $arguments = []): array
    {
        ob_start();
        try {
            $code = Artisan::call($command, $arguments);
        } finally {
            $echoed = ob_get_clean();
        }

        return [$code, $echoed.Artisan::output()];
    }
}
