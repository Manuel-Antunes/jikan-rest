<?php

namespace App\GraphQL\Support;

final class DateFormatter
{
    /** @param  array{day?: ?int, month?: ?int, year?: ?int}|null  $prop  as Jikan stores `aired.prop.from` */
    public static function format(?array $prop): ?string
    {
        $year = $prop['year'] ?? null;
        if ($year === null) {
            return null;
        }
        $month = $prop['month'] ?? null;
        $day = $prop['day'] ?? null;

        return match (true) {
            $month === null => sprintf('%04d', $year),
            $day === null => sprintf('%04d-%02d', $year, $month),
            default => sprintf('%04d-%02d-%02d', $year, $month, $day),
        };
    }
}
