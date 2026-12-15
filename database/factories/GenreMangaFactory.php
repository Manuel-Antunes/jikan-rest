<?php

namespace Database\Factories;

use App\Models\GenreManga;

class GenreMangaFactory extends GenreFactory
{
    protected $model = GenreManga::class;

    protected string $mediaType = 'manga';
}
