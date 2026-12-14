<?php

namespace App\Casts;

use Illuminate\Support\Facades\Log;
use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Creation\CreationContext;

/**
 * This class ensures that "?sfw" and "?kids" boolean type query string parameters in the url would be interpreted as "true"
 */
final class ContextualBooleanCast implements Cast
{

    public function cast(DataProperty $property, mixed $value, array $properties, CreationContext $context): mixed
    {
        $propertyName = $property->name;

        // If value is already true, return it
        if ($value === true) {
            return true;
        }

        return $value;
    }
}
