<?php

namespace App\Concerns;

use Carbon\Carbon;
use Jikan\Helper\Parser;

trait JikanSearchHelpers
{
    protected function toTypeSenseCompatibleNestedField(string $fieldName): array
    {
        $field = $this->{$fieldName};

        if (! is_array($field) && ! is_object($field)) {
            return $field;
        }

        return collect($field)->to2dArrayWithDottedKeys($field, $fieldName.'.');
    }

    protected function getMalIdsOfField(mixed $field): array
    {
        if (is_null($field)) {
            return [];
        }

        return array_map(function ($elem) {
            return $elem['mal_id'];
        }, $field);
    }

    protected function convertToTimestamp(mixed $datetime): int
    {
        if ($datetime instanceof \DateTimeInterface) {
            return $datetime->getTimestamp();
        }

        if ($datetime instanceof Carbon) {
            return $datetime->toDateTime()->getTimestamp();
        }

        return $datetime ? Parser::parseDate($datetime)->getTimestamp() : 0;
    }

    protected function simplifyStringForSearch($val): string
    {
        if (! $val) {
            return '';
        }

        return preg_replace('/[^[:alnum:][:space:]]/u', ' ', $val) ?? '';
    }
}
