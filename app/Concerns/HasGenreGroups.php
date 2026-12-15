<?php

namespace App\Concerns;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The genre model of a media type (anime, manga) keeps the explicit genres, themes and demographics
 * in their own collections. Models using this trait must declare the `$mediaType` static property.
 */
trait HasGenreGroups
{
    public static function explicitGenres(): Collection
    {
        return DB::table('explicit_genres_'.static::$mediaType)->get();
    }

    public static function themes(): Collection
    {
        return DB::table('themes_'.static::$mediaType)->get();
    }

    public static function demographics(): Collection
    {
        return DB::table('demographics_'.static::$mediaType)->get();
    }

    /**
     * Genres, explicit genres, themes and demographics in one collection.
     */
    public static function withAllGroups(): Collection
    {
        return static::query()->get()
            ->concat(static::explicitGenres()->all())
            ->concat(static::themes()->all())
            ->concat(static::demographics()->all());
    }
}
