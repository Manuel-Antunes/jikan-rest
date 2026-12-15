<?php

namespace App\Features;

use App\Dto\CharacterMangaLookupCommand;
use App\Http\Resources\V4\CharacterMangaCollection;
use App\Models\Character;
use App\Models\JikanApiModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @extends ItemLookupHandler<CharacterMangaLookupCommand, JsonResponse>
 */
final class CharacterMangaLookupHandler extends ItemLookupHandler
{
    protected string $model = Character::class;

    protected function resource(JikanApiModel $results): JsonResource
    {
        /** @noinspection PhpUndefinedMethodInspection */
        return new CharacterMangaCollection(
            $results['mangaography']
        );
    }

    /**
     * {@inheritDoc}
     */
    public function requestClass(): string
    {
        return CharacterMangaLookupCommand::class;
    }
}
