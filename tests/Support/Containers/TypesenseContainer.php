<?php

declare(strict_types=1);

namespace Tests\Support\Containers;

use Testcontainers\Container\GenericContainer;
use Testcontainers\Wait\WaitForHttp;

final class TypesenseContainer extends GenericContainer
{
    public const PORT = 8108;

    public const API_KEY = 'test';

    public function __construct(string $version = '0.24.1')
    {
        parent::__construct('docker.io/typesense/typesense:' . $version);

        $this
            ->withExposedPorts(self::PORT . '/tcp')
            ->withTmpfs('/data')
            ->withCommand([
                '--data-dir', '/data',
                '--api-key', self::API_KEY,
                '--enable-cors',
            ])
            ->withWait((new WaitForHttp(self::PORT, 30_000))->withPath('/health'));
    }
}
