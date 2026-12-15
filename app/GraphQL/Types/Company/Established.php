<?php

namespace App\GraphQL\Types\Company;

use App\Models\Producers;
use Illuminate\Support\Carbon;
use MongoDB\BSON\UTCDateTime;

/** The document keeps the day MyAnimeList lists as an ISO date-time; `Date` wants the day. */
final class Established
{
    public function __invoke(Producers $root): ?string
    {
        $established = $root->getAttribute('established');

        return match (true) {
            $established === null => null,
            $established instanceof UTCDateTime => Carbon::instance($established->toDateTime())->toDateString(),
            default => Carbon::parse($established)->toDateString(),
        };
    }
}
