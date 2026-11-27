<?php

declare(strict_types=1);

namespace Lidio\Http;

use Lidio\Exception\ConnectionException;

/**
 * Minimal HTTP transport used by the SDK. Implement it to plug in Guzzle, Symfony HttpClient,
 * a proxy, logging, or a fake for tests.
 */
interface HttpClientInterface
{
    /**
     * @param array<string, string> $headers
     *
     * @throws ConnectionException when the request cannot be completed
     */
    public function post(string $url, array $headers, string $body, int $timeout, int $connectTimeout): HttpResponse;
}
