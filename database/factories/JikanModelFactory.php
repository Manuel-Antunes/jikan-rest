<?php

namespace Database\Factories;

use App\CarbonDateRange;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Jikan\Model\Common\DateRange;
use JMS\Serializer\Serializer;
use Spatie\Enum\Laravel\Faker\FakerEnumProvider;

abstract class JikanModelFactory extends Factory
{
    public function configure(): JikanModelFactory|static
    {
        $this->faker->addProvider(new FakerEnumProvider($this->faker));
        if (array_key_exists('GITHUB_JOB', $_ENV) && $_ENV['GITHUB_JOB'] !== '') {
            $this->faker->seed($_ENV['GITHUB_JOB']);
        } else {
            $this->faker->seed(Str::random());
        }

        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function definition(): array
    {
        return $this->serializeStateDefinition($this->definitionInternal());
    }

    public function serializeStateDefinition($stateDefinition): array
    {
        /**
         * @var Serializer $serializer
         */
        $serializer = app('SerializerV4');
        $translated = array_merge([], $stateDefinition);
        foreach ($stateDefinition as $k => $v) {
            if ($v instanceof DateRange || $v instanceof CarbonDateRange) {
                $converted = $serializer->toArray([$k => $v]);
                $translated[$k] = $converted[$k];
            }
        }

        return $translated;
    }

    abstract protected function definitionInternal(): array;
}
