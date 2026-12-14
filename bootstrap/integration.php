<?php

declare(strict_types=1);

use Testcontainers\Modules\MongoDBContainer;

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

// Disponibiliza a conexão para todas as aplicações Laravel
// inicializadas durante a execução dos testes.
foreach (
    [
        'MONGODB_URI' => $uri,
        'MONGODB_DATABASE' => 'test',
    ] as $key => $value
) {
    putenv("{$key}={$value}");

    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

// Encerra o container quando o processo PHPUnit terminar.
register_shutdown_function(
    static function () use ($mongo): void {
        $mongo->stop();
    },
);
