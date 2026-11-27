<?php

declare(strict_types=1);

namespace Lidio\Tests\Fixtures;

use Lidio\Http\HttpClientInterface;
use Lidio\Http\HttpResponse;

final class FakeHttpClient implements HttpClientInterface
{
    /** @var HttpResponse[] */
    private array $responses = [];

    /** @var array<int, array{url: string, headers: array<string, string>, body: string}> */
    public array $requests = [];

    /**
     * @param array<string, mixed>|string $body
     */
    public function queue($body, int $status = 200): self
    {
        $this->responses[] = new HttpResponse($status, is_string($body) ? $body : (string) json_encode($body));

        return $this;
    }

    public function post(string $url, array $headers, string $body, int $timeout, int $connectTimeout): HttpResponse
    {
        $this->requests[] = ['url' => $url, 'headers' => $headers, 'body' => $body];

        if ($this->responses === []) {
            throw new \LogicException('No fake response queued.');
        }

        return array_shift($this->responses);
    }

    /**
     * @return array<string, mixed>
     */
    public function lastJson(): array
    {
        $last = end($this->requests);

        return json_decode($last['body'], true);
    }
}
