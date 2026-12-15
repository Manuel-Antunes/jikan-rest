<?php

namespace App\Dto\Concerns;

use Illuminate\Support\Collection;
use Spatie\LaravelData\Support\DataConfig;
use Spatie\LaravelData\Support\DataProperty;

/**
 * A trait for preparing the incoming data before passing it through the data pipeline.
 * All preparation logic lives here.
 * https://spatie.be/docs/laravel-data/v4/advanced-usage/pipeline
 */
trait PreparesData
{
    public static function prepareForPipeline(array|Collection $properties): array
    {
        // let's always set the limit parameter to the globally configured default value
        if (property_exists(static::class, 'limit') && ! array_key_exists('limit', $properties)) {
            $properties['limit'] = max_results_per_page(
                property_exists(static::class, 'defaultLimit') ? static::$defaultLimit : null
            );
        }

        // we want to cast "true" and "false" string values to boolean before validation, so let's take all properties
        // of the class which are bool or bool|Optional type, and using their name read the values from the incoming
        // collection, and if they are present have such a value, convert them.
        $dataClass = app(DataConfig::class)->getDataClass(static::class);
        foreach ($dataClass->properties as $property) {
            /**
             * @var DataProperty $property
             */
            // the name can be different in the $properties variable, so let's check if there is an input name mapping
            // for the property and use that instead if present.
            $propertyRawName = $property->inputMappedName ?? $property->name;
            if (array_key_exists($propertyRawName, $properties)) {
                $propertyVal = $properties[$propertyRawName];
                if ($property->type->acceptsType('bool')) {
                    // Changed because of the way that Spatie's data pipeline works. If the property is a optional bool, and the value is null, we want to treat it as true, for values like ?continuing, which is a common pattern in query strings. If the value is "true" or "false", we want to cast it to the appropriate boolean value.
                    if ($propertyVal === null) {
                        $propertyVal = true;
                    }
                    if ($propertyVal === 'true') {
                        $propertyVal = true;
                    }
                    if ($propertyVal === 'false') {
                        $propertyVal = false;
                    }
                }
                // if the property is optional and the value is an empty string, we want to ignore it.
                // For bool types, we leave empty string as-is for the cast to handle
                if ($property->type->isOptional && $propertyVal === '' && ! $property->type->acceptsType('bool')) {
                    $propertyVal = null;
                }

                if (! is_null($propertyVal)) {
                    $properties[$propertyRawName] = $propertyVal;
                } else {
                    unset($properties[$propertyRawName]);
                }
            }
        }

        return $properties;
    }
}
