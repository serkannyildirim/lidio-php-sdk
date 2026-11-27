<?php

declare(strict_types=1);

namespace Lidio\Http;

use Lidio\Exception\ConnectionException;

/**
 * Default transport based on ext-curl. TLS certificate verification is always on.
 */
final class CurlHttpClient implements HttpClientInterface
{
    /** @var array<int, mixed> */
    private array $extraOptions;

    /**
     * @param array<int, mixed> $extraOptions additional CURLOPT_* options (e.g. a proxy).
     *                                        TLS verification options cannot be disabled here.
     */
    public function __construct(array $extraOptions = [])
    {
        if (!function_exists('curl_init')) {
            throw new \LogicException('The curl PHP extension is required by Lidio\Http\CurlHttpClient.');
        }

        unset($extraOptions[CURLOPT_SSL_VERIFYPEER], $extraOptions[CURLOPT_SSL_VERIFYHOST]);
        $this->extraOptions = $extraOptions;
    }

    public function post(string $url, array $headers, string $body, int $timeout, int $connectTimeout): HttpResponse
    {
        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = $name . ': ' . $value;
        }

        $ch = curl_init($url);
        if ($ch === false) {
            throw new ConnectionException('Could not initialise curl.');
        }

        $options = [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $headerLines,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => $connectTimeout,
            CURLOPT_FOLLOWLOCATION => false,
        ] + $this->extraOptions;
        $options[CURLOPT_SSL_VERIFYPEER] = true;
        $options[CURLOPT_SSL_VERIFYHOST] = 2;

        curl_setopt_array($ch, $options);

        $responseBody = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $errorNumber = curl_errno($ch);
        $error = curl_error($ch);
        if (PHP_VERSION_ID < 80000) {
            curl_close($ch);
        }

        if ($responseBody === false || $errorNumber !== 0) {
            throw new ConnectionException(sprintf('Request to %s failed: %s (curl error %d)', $url, $error, $errorNumber));
        }

        return new HttpResponse($status, (string) $responseBody);
    }
}
