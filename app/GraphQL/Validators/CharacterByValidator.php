<?php

namespace App\GraphQL\Validators;

use Nuwave\Lighthouse\Validation\Validator;

/** `CharacterBy` takes exactly one key (Lighthouse has no `@oneOf`, and the supergraph would drop it anyway). */
final class CharacterByValidator extends Validator
{
    private const MESSAGE = 'Give exactly one of `id` or `malId`.';

    public function rules(): array
    {
        // neither key fails required_without, both keys fail prohibits: one rule covers the two cases
        return ['id' => ['required_without:malId', 'prohibits:malId']];
    }

    public function messages(): array
    {
        return ['id.required_without' => self::MESSAGE, 'id.prohibits' => self::MESSAGE];
    }
}
