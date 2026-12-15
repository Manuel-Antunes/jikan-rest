<?php

namespace Database\Factories;

use App\Models\GenreAnime;

class GenreAnimeFactory extends GenreFactory
{
    protected $model = GenreAnime::class;

    protected string $mediaType = 'anime';
}
