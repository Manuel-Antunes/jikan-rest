<?php

namespace App\GraphQL\Support;

use App\Models\Anime;
use App\Models\Character;
use App\Models\Club;
use App\Models\Magazine;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Producers;
use App\Models\Profile;
use Nuwave\Lighthouse\GlobalId\GlobalId;
use Nuwave\Lighthouse\GlobalId\GlobalIdException;
use Nuwave\Lighthouse\Schema\TypeRegistry;

/**
 * `Query.node` and `nodes`: a global id (`Type:key`) to the stub of that type, with no I/O; `@hydrate` loads what the
 * query selects. A new entity is a line in MODELS (a model using Hydratable) once its type is in the schema, and its
 * SDL `implements Node`.
 *
 * Not `@node` of Lighthouse: that one adds its own `id` field to the type, decodes the argument strictly (an error,
 * where here a malformed id is no node), and has no `nodes`. The strict message (`StrictGlobalId`) stays with the
 * arguments `@globalId` decodes (`anime(by: {id})`).
 */
final class NodeStubs
{
    /** GraphQL type => the model that stores it. A type that is not in the schema (yet) is skipped. */
    private const MODELS = [
        'Anime' => Anime::class,
        'Manga' => Manga::class,
        'Character' => Character::class,
        'Person' => Person::class,
        'Company' => Producers::class,
        'Club' => Club::class,
        'Magazine' => Magazine::class,
        'MyAnimeListUser' => Profile::class,
    ];

    /** The key of a `Genre`: the media of the list and the MyAnimeList number, which the media numbers apart. */
    private const GENRE_KEY = '/^(anime|manga)-([1-9]\d*)$/';

    public function __construct(private readonly GlobalId $globalId, private readonly TypeRegistry $types) {}

    /** The stub the global id names, or null when it names no node. */
    public function find(string $globalId): mixed
    {
        try {
            [$type, $key] = $this->globalId->decode($globalId);
        } catch (GlobalIdException) {
            return null;
        }
        if (! $this->types->has($type)) {
            return null;
        }

        if ($type === 'Genre') {
            return preg_match(self::GENRE_KEY, $key, $m) ? ['id' => $key, 'media' => $m[1], 'mal_id' => (int) $m[2]] : null;
        }

        $model = self::MODELS[$type] ?? null;
        $valid = $model !== null && ($model::keyColumn() !== 'mal_id' ? $key !== '' : ctype_digit($key) && (int) $key > 0);

        return $valid ? $model::stubFor($model::keyColumn() === 'mal_id' ? (int) $key : $key) : null;
    }

    /** The GraphQL type of a stub or a loaded node, for the `Node` interface. */
    public static function typeOf(mixed $node): string
    {
        return is_array($node) ? 'Genre' : (string) array_search($node::class, self::MODELS, true);
    }
}
