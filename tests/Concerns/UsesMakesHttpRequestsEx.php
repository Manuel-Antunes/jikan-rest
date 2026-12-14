<?php

namespace Tests\Concerns;

use Illuminate\Testing\TestResponse;

/**
 * @codeCoverageIgnore
 */
trait UsesMakesHttpRequestsEx
{
    // TODO: in a near future we need to stop using this trait and use the default Laravel way of making HTTP requests in tests, which is already provided by the TestCase class.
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
