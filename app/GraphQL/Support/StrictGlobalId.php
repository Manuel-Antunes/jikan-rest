<?php

namespace App\GraphQL\Support;

use Nuwave\Lighthouse\GlobalId\Base64GlobalId;
use Nuwave\Lighthouse\GlobalId\GlobalIdException;

/** Lighthouse's global ids, decoded strictly: anything that is not base64 `Type:id` answers one clear client error. */
final class StrictGlobalId extends Base64GlobalId
{
    public function decode(string $globalID): array
    {
        $parts = explode(':', (string) base64_decode($globalID, true));

        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            throw new GlobalIdException("`{$globalID}` is not a valid global id.");
        }

        return $parts;
    }
}
