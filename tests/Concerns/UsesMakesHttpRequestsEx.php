<?php

namespace Tests\Concerns;

use Illuminate\Testing\TestResponse;

/**
 * @codeCoverageIgnore
 */
trait UsesMakesHttpRequestsEx
{
    protected ?TestResponse $lastResponse = null;

    protected function getBaseUri(): string
    {
        return "/";
    }

    public function assertStatus(int|string $status): TestResponse
    {
        return $this->lastResponse->assertStatus($status);
    }

    /**
     * @param array $params
     * @return array
     */
    public function getJsonResponse(array $params, ?string $baseUri = null): array
    {
        $parameters = http_build_query($params);
        $uri = $baseUri ?? $this->getBaseUri() . "?" . $parameters;

        $this->lastResponse = $this->get($uri);

        return $this->lastResponse->json();
    }

    protected function tearDownUsesMakesHttpRequestsEx(): void
    {
        $this->lastResponse = null;
    }
}
