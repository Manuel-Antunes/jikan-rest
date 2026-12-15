<?php

namespace App\GraphQL\Support;

/** `startDate` / `endDate` of a work, read from the date range property at `path()`. */
abstract class WorkDate
{
    /** e.g. `aired.prop.from` */
    abstract protected function path(): string;

    public function __invoke(mixed $root): ?string
    {
        return DateFormatter::format(data_get($root, $this->path()));
    }
}
