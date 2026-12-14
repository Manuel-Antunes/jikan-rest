<?php

declare(strict_types=1);

use Testcontainers\Modules\MongoDBContainer;
use Tests\Support\Containers\TypesenseContainer;

// Mantém a configuração de testes que você já possui.
require __DIR__ . '/tests.php';

// Inicia um único MongoDB para toda a execução da suíte.
$mongo = (new MongoDBContainer(
    version: '8.0',
    username: 'test',
    password: 'test',
    database: 'admin',
))->start();

$uri = sprintf(
    'mongodb://%s:%s@%s:%d/?authSource=admin',
    rawurlencode('test'),
    rawurlencode('test'),
    $mongo->getHost(),
    $mongo->getMappedPort(27017),
);

$typesense = null;

// Encerra os containers mesmo se um deles falhar ao iniciar.
register_shutdown_function(
    static function () use ($mongo, &$typesense): void {
        $typesense?->stop();
        $mongo->stop();
    },
);

// Inicia um único Typesense para toda a execução da suíte.
$typesense = (new TypesenseContainer())->start();

// Disponibiliza a conexão para todas as aplicações Laravel
// inicializadas durante a execução dos testes.
foreach (
    [
        'MONGODB_URI' => $uri,
        'MONGODB_DATABASE' => 'test',
        'SCOUT_DRIVER' => 'typesense',
        'TYPESENSE_API_KEY' => TypesenseContainer::API_KEY,
        'TYPESENSE_HOST' => $typesense->getHost(),
        'TYPESENSE_PORT' => (string) $typesense->getMappedPort(TypesenseContainer::PORT),
        'TYPESENSE_PROTOCOL' => 'http',
        'TYPESENSE_PATH' => '',
    ] as $key => $value
) {
    putenv("{$key}={$value}");

    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}
