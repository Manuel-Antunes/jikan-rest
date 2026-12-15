<?php

namespace Tests\Support;

/**
 * A Jikan model that carries the array its serialization is: MalClient's methods are typed, so a fake cannot answer
 * with an array, and building every Jikan model by hand says less than the JSON the tests are about. RawJikan::of() makes
 * an instance of a subclass of the model the method returns, and `serializer()` serializes it to that array.
 */
final class RawJikan
{
    public static function of(string $model, array $raw): object
    {
        $name = 'Raw'.str_replace('\\', '', $model);
        $class = "Tests\\Support\\Raw\\{$name}";
        if (! class_exists($class, false)) {
            eval("namespace Tests\\Support\\Raw; final class {$name} extends \\{$model} { public array \$raw = []; }");
        }

        $instance = (new \ReflectionClass($class))->newInstanceWithoutConstructor();
        $instance->raw = $raw;

        return $instance;
    }

    /** The real serializer, except that a RawJikan model is its array. */
    public static function serializer(object $real): object
    {
        return new class($real)
        {
            public function __construct(private readonly object $real) {}

            public function toArray(mixed $data, ...$arguments): array
            {
                return is_object($data) && property_exists($data, 'raw') && str_starts_with($data::class, 'Tests\\Support\\Raw\\')
                    ? $data->raw
                    : $this->real->toArray($data, ...$arguments);
            }

            public function __call(string $method, array $arguments): mixed
            {
                return $this->real->{$method}(...$arguments);
            }
        };
    }
}
