<?php

namespace App\GraphQL\Exceptions;

use GraphQL\Error\ClientAware;
use GraphQL\Error\ProvidesExtensions;

/**
 * A work the catalog could not serve. `retryable` tells the client whether asking again may help:
 * false when MyAnimeList says the id does not exist, true when it could not be reached and the base has no copy.
 * `previous` is the upstream exception (when there is one): the REST handler renders its answer from it.
 */
final class CatalogNotFoundException extends \RuntimeException implements ClientAware, ProvidesExtensions
{
    private function __construct(string $message, private readonly bool $retryable, ?\Throwable $previous)
    {
        parent::__construct($message, 0, $previous);
    }

    public static function notFound(?\Throwable $previous = null): self
    {
        return new self('Not found on MyAnimeList.', false, $previous);
    }

    public static function retryable(?\Throwable $previous = null): self
    {
        return new self('MyAnimeList is unavailable and the catalog has no copy yet; try again later.', true, $previous);
    }

    public function isRetryable(): bool
    {
        return $this->retryable;
    }

    public function isClientSafe(): bool
    {
        return true;
    }

    public function getExtensions(): array
    {
        return ['code' => 'NOT_FOUND', 'retryable' => $this->retryable];
    }
}
