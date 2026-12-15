<?php

namespace App\GraphQL\Validators;

use Nuwave\Lighthouse\Validation\Validator;

/** `MyAnimeListUserBy` takes exactly one key: the global id or the username. */
final class MyAnimeListUserByValidator extends Validator
{
    private const MESSAGE = 'Give exactly one of `id` or `username`.';

    public function rules(): array
    {
        return ['id' => ['required_without:username', 'prohibits:username']];
    }

    public function messages(): array
    {
        return ['id.required_without' => self::MESSAGE, 'id.prohibits' => self::MESSAGE];
    }
}
