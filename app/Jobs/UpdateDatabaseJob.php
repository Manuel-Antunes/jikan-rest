<?php

namespace App\Jobs;

use App\Http\HttpHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Class UpdateDatabaseJob
 */
class UpdateDatabaseJob extends Job
{
    public $timeout = 60;

    public $retryAfter = 60;

    protected $request;

    protected $requestUri;

    protected $requestType;

    protected $requestCacheTtl;

    protected $fingerprint;

    protected $table;

    /**
     * Create a new job instance.
     */
    public function __construct(Request $request, $table)
    {
        $this->table = $table;
        $this->fingerprint = HttpHelper::resolveRequestFingerprint($request);

        $this->requestType = HttpHelper::requestType($request);
        $this->requestCacheTtl = HttpHelper::requestCacheExpiry($this->requestType);
    }

    public function handle(): void
    {

        $response = app('GuzzleClient')
            ->request(
                'GET',
                config('app.url').$this->requestUri,
                [
                    'headers' => [
                        'auth' => config('app.key'), // skips middleware
                    ],
                ]
            );

        $cache = json_decode($response->getBody()->getContents(), true);
        unset($cache['request_hash'], $cache['request_cached'], $cache['request_cache_expiry'], $cache['DEVELOPMENT_NOTICE'], $cache['MIGRATION']);
        $cache = json_encode($cache);

        DB::table($this->table)
            ->where('request_hash', $this->fingerprint)
            ->update(array_merge(
                [
                    'expiresAt' => Carbon::createFromTimestampMsUTC((time() + $this->requestCacheTtl) * 1000),
                    'request_hash' => $this->fingerprint,
                ],
                json_decode($cache, true)
            ));

        sleep((int) config('jikan.queue_delay_per_job'));
    }

    public function failed(\Exception $e)
    {
        Log::error($e->getMessage());
    }
}
