<?php

namespace App\GraphQL\Types\Person;

use App\GraphQL\Support\PeoplePictures;
use App\Support\PersonDocuments;

final class Pictures extends PeoplePictures
{
    protected function documents(): string
    {
        return PersonDocuments::class;
    }
}
