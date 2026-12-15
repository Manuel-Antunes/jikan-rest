<?php

namespace Tests\Support;

/**
 * An `https://` stream wrapper that answers from memory, so code calling file_get_contents('https://...') (the indexer
 * commands do, for the remote MAL id caches and for their own REST API) never touches the network.
 * A url that is not served fails to open, which PHP reports as a warning, like a refused connection would.
 */
final class FakeHttpsStream
{
    /** @var array<string, string> url => body */
    public static array $served = [];

    /** @var string[] every url asked for, in order */
    public static array $requested = [];

    /** @var resource|null set by PHP */
    public $context;

    private string $body = '';

    private int $position = 0;

    public static function install(array $served): void
    {
        self::$served = $served;
        self::$requested = [];
        if (in_array('https', stream_get_wrappers(), true)) {
            stream_wrapper_unregister('https');
        }
        stream_wrapper_register('https', self::class);
    }

    public static function uninstall(): void
    {
        if (in_array('https', stream_get_wrappers(), true)) {
            stream_wrapper_unregister('https');
        }
        stream_wrapper_restore('https');
        self::$served = self::$requested = [];
    }

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        self::$requested[] = $path;
        if (! array_key_exists($path, self::$served)) {
            return false;
        }
        $this->body = self::$served[$path];

        return true;
    }

    public function stream_read(int $count): string|false
    {
        $chunk = substr($this->body, $this->position, $count);
        $this->position += strlen($chunk);

        return $chunk;
    }

    public function stream_eof(): bool
    {
        return $this->position >= strlen($this->body);
    }

    public function stream_stat(): array|false
    {
        return ['size' => strlen($this->body)];
    }

    public function stream_set_option(int $option, int $arg1, ?int $arg2): bool
    {
        return false;
    }
}
