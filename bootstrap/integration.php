<?php

declare(strict_types=1);

use Docker\API\Exception\ContainerDeleteNotFoundException;
use Testcontainers\ContainerClient\DockerContainerClient;
use Testcontainers\Modules\MongoDBContainer;
use Tests\Support\Containers\TypesenseContainer;

// Mantém a configuração de testes que você já possui.
require __DIR__.'/tests.php';

// O PHP não roda shutdown function quando a execução morre por sinal (Ctrl+C, timeout do Nx ou do terminal) e o
// testcontainers-php não tem Ryuk: cada container leva o PID da execução que o subiu, e toda execução remove antes os
// de execuções que já não existem. Sem isso, cada execução interrompida deixava um MongoDB e um Typesense rodando.
$owner = 'app.desu.anime-federation.tests.pid';
$docker = DockerContainerClient::getDockerClient();
$remove = static function (string $id) use ($docker): void {
    try {
        $docker->containerDelete($id, ['force' => true, 'v' => true]); // v: os volumes anônimos do MongoDB também
    } catch (ContainerDeleteNotFoundException) {
    } catch (Throwable $e) {
        // segue para o próximo container: um erro aqui não pode deixar o outro rodando
        fwrite(STDERR, "Não removeu o container de teste {$id}: {$e->getMessage()}\n");
    }
};
$alive = static fn (int $pid): bool => posix_kill($pid, 0) || posix_get_last_error() === 1; // 1: EPERM, existe
foreach ($docker->containerList(['all' => true, 'filters' => json_encode(['label' => [$owner]])]) ?? [] as $leftover) {
    $pid = (int) ($leftover->getLabels()[$owner] ?? 0);
    if ($pid > 0 && ! $alive($pid)) {
        $remove($leftover->getId());
    }
}
// Remove os containers desta execução: os achados pelo rótulo (um container cujo start() ainda espera ficar pronto já o
// tem) e os já iniciados; quem chegar primeiro remove, os seguintes não acham mais nada. Uma shutdown function sozinha não basta: o PHPUnit
// registra a dele antes deste bootstrap e, quando a execução termina antes da hora (sinal, erro fatal, exit() num teste),
// ela relata "Premature end of PHP process" e chama exit(2), e um exit() numa shutdown function cancela as seguintes.
// Por isso a remoção roda também no tratador de sinal e no destrutor de um objeto global (o PHP destrói os objetos numa
// etapa depois das shutdown functions). SIGKILL não se captura: fica para a limpeza acima, na execução seguinte.
$labels = [$owner => (string) getmypid()];
$started = [];
$cleanup = static function () use ($docker, $owner, $labels, $remove, &$started): void {
    $ids = array_splice($started, 0);
    try {
        $filters = json_encode(['label' => [$owner.'='.$labels[$owner]]]);
        foreach ($docker->containerList(['all' => true, 'filters' => $filters]) ?? [] as $container) {
            $ids[] = $container->getId();
        }
    } catch (Throwable) {
        // no destrutor, a resposta da listagem chega vazia: ficam os ids já conhecidos (o DELETE não tem corpo)
    }
    foreach (array_unique($ids) as $id) {
        $remove($id);
    }
};
register_shutdown_function($cleanup);
$GLOBALS['__testContainersCleanup'] = new class($cleanup)
{
    public function __construct(private readonly Closure $cleanup) {}

    public function __destruct()
    {
        ($this->cleanup)();
    }
};
// Ctrl+C (SIGINT) e o cancelamento do Nx, da IDE ou de um timeout (SIGTERM, SIGHUP)
if (function_exists('pcntl_async_signals')) {
    pcntl_async_signals(true);
    foreach ([SIGINT, SIGTERM, SIGHUP] as $signal) {
        pcntl_signal($signal, static function (int $signal) use ($cleanup): never {
            $cleanup();
            exit(128 + $signal);
        });
    }
}

// Inicia um único MongoDB para toda a execução da suíte.
$mongo = (new MongoDBContainer(
    version: '8.0',
    username: 'test',
    password: 'test',
    database: 'admin',
))->withLabels($labels)->start();
$started[] = $mongo->getId();

$uri = sprintf(
    'mongodb://%s:%s@%s:%d/?authSource=admin',
    rawurlencode('test'),
    rawurlencode('test'),
    $mongo->getHost(),
    $mongo->getMappedPort(27017),
);

// Inicia um único Typesense para toda a execução da suíte.
$typesense = (new TypesenseContainer)->withLabels($labels)->start();
$started[] = $typesense->getId();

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
