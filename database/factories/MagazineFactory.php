<?php

namespace Database\Factories;

use App\Models\Magazine;
use Tests\Concerns\UsesJikanDataGenerator;

final class MagazineFactory extends JikanModelFactory
{
    use UsesJikanDataGenerator;

    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Magazine::class;

    protected function definitionInternal(): array
    {
        $mal_id = $this->createMalId();
        $name = $this->createTitle();
        $url = $this->createMalUrl($mal_id, 'manga/magazine');
        $count = $this->faker->numberBetween(1, 999);

        return [
            'mal_id' => $mal_id,
            'name' => $name,
            'url' => $url,
            'count' => $count,
        ];
    }
}
