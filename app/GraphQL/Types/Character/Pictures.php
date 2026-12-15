<?php

namespace App\GraphQL\Types\Character;

use App\GraphQL\Support\PeoplePictures;
use App\Support\CharacterDocuments;

final class Pictures extends PeoplePictures
{
    protected function documents(): string
    {
        return CharacterDocuments::class;
    }
}
