<?php

declare(strict_types=1);

namespace Lidio;

/**
 * Merchant credentials and connection settings.
 *
 * - merchantCode: the "MerchantCode" header value given by Lidio.
 * - apiKey:       the server-to-server API key. Sent as "Authorization: MxS2S <apiKey>".
 *                 A value that already starts with "MxS2S " is accepted too.
 * - apiPassword:  used only to verify the "ParametersHash" header of notifications.
 *                 It is a different value from the API key; request it from Lidio.
 */
final class Config
{
    private const AUTH_PREFIX = 'MxS2S ';

    private string $merchantCode;
    private string $apiKey;
    private string $environment;
    private ?string $apiPassword;
    private string $baseUrl;
    private int $timeout;
    private int $connectTimeout;

    /**
     * @param array{base_url?: string, timeout?: int, connect_timeout?: int} $options
     */
    public function __construct(
        string $merchantCode,
        string $apiKey,
        string $environment = Environment::TEST,
        ?string $apiPassword = null,
        array $options = []
    ) {
        if (trim($merchantCode) === '') {
            throw new \InvalidArgumentException('Merchant code must not be empty.');
        }

        $apiKey = trim($apiKey);
        if (stripos($apiKey, self::AUTH_PREFIX) === 0) {
            $apiKey = trim(substr($apiKey, strlen(self::AUTH_PREFIX)));
        }
        if ($apiKey === '') {
            throw new \InvalidArgumentException('API key must not be empty.');
        }

        $this->merchantCode = trim($merchantCode);
        $this->apiKey = $apiKey;
        $this->environment = $environment;
        $this->apiPassword = ($apiPassword !== null && $apiPassword !== '') ? $apiPassword : null;
        $this->baseUrl = rtrim($options['base_url'] ?? Environment::baseUrl($environment), '/');
        $this->timeout = (int) ($options['timeout'] ?? 30);
        $this->connectTimeout = (int) ($options['connect_timeout'] ?? 10);
    }

    public static function test(string $merchantCode, string $apiKey, ?string $apiPassword = null, array $options = []): self
    {
        return new self($merchantCode, $apiKey, Environment::TEST, $apiPassword, $options);
    }

    public static function production(string $merchantCode, string $apiKey, ?string $apiPassword = null, array $options = []): self
    {
        return new self($merchantCode, $apiKey, Environment::PRODUCTION, $apiPassword, $options);
    }

    public function getMerchantCode(): string
    {
        return $this->merchantCode;
    }

    public function getAuthorizationHeader(): string
    {
        return self::AUTH_PREFIX . $this->apiKey;
    }

    public function getEnvironment(): string
    {
        return $this->environment;
    }

    public function isProduction(): bool
    {
        return $this->environment === Environment::PRODUCTION;
    }

    public function getApiPassword(): ?string
    {
        return $this->apiPassword;
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    public function getTimeout(): int
    {
        return $this->timeout;
    }

    public function getConnectTimeout(): int
    {
        return $this->connectTimeout;
    }
}
