<?php

declare(strict_types=1);

namespace Lidio;

use Lidio\Exception\ApiException;
use Lidio\Exception\ConnectionException;
use Lidio\Exception\LidioException;
use Lidio\Exception\ValidationException;
use Lidio\HostedPayment\HostedPaymentRequest;
use Lidio\HostedPayment\PaymentStatusResponse;
use Lidio\HostedPayment\StartHostedPaymentResponse;
use Lidio\Http\CurlHttpClient;
use Lidio\Http\HttpClientInterface;
use Lidio\Notification\NotificationParser;

/**
 * Entry point of the SDK.
 *
 *     $lidio = new LidioClient(Config::test('MERCHANT', 'api-key', 'api-password'));
 *     $response = $lidio->startHostedPayment($request);
 */
final class LidioClient
{
    public const VERSION = '0.1.0';

    private Config $config;
    private HttpClientInterface $http;

    public function __construct(Config $config, ?HttpClientInterface $http = null)
    {
        $this->config = $config;
        $this->http = $http ?? new CurlHttpClient();
    }

    public function getConfig(): Config
    {
        return $this->config;
    }

    /**
     * Starts a hosted payment and returns the payment page URL.
     *
     * Store the order (id, amount, currency) before calling this, so that you can verify the
     * payment later with getHostedPaymentStatus().
     *
     * @throws ValidationException when the request is invalid (nothing is sent)
     * @throws ConnectionException when Lidio cannot be reached
     * @throws ApiException        when Lidio's answer cannot be read
     */
    public function startHostedPayment(HostedPaymentRequest $request): StartHostedPaymentResponse
    {
        return new StartHostedPaymentResponse($this->call('StartHostedPaymentProcess', $request->toArray()));
    }

    /**
     * Returns the current status of a hosted payment. This is the source of truth for the result.
     *
     * @param string|null $systemTransId optional; without it Lidio returns the most advanced session of the order
     * @param array<string, mixed> $extra other documented fields, e.g. ['clientIp' => ..., 'clientUserAgent' => ...]
     *
     * @throws ConnectionException
     * @throws ApiException
     */
    public function getHostedPaymentStatus(string $orderId, ?string $systemTransId = null, array $extra = []): PaymentStatusResponse
    {
        if ($orderId === '') {
            throw new ValidationException(['Order id is required.']);
        }

        $body = ['orderId' => $orderId];
        if ($systemTransId !== null && $systemTransId !== '') {
            $body['systemTransId'] = $systemTransId;
        }

        return new PaymentStatusResponse($this->call('GetHostedPaymentStatus', array_replace($body, $extra)));
    }

    /**
     * Notification parser using the API password from the config.
     *
     * @throws \LogicException when no API password is configured
     */
    public function notifications(): NotificationParser
    {
        $password = $this->config->getApiPassword();
        if ($password === null) {
            throw new \LogicException('Set the API password in Config to verify Lidio notifications.');
        }

        return new NotificationParser($password);
    }

    /**
     * Calls any Lidio API method that has no dedicated helper yet and returns the decoded JSON.
     *
     * @param array<string, mixed> $body
     *
     * @throws ConnectionException
     * @throws ApiException
     *
     * @return array<string, mixed>
     */
    public function call(string $method, array $body): array
    {
        if (!preg_match('/^[A-Za-z0-9\/]+$/', $method)) {
            throw new \InvalidArgumentException(sprintf('Invalid Lidio method name "%s".', $method));
        }

        $json = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
        if ($json === false) {
            throw new LidioException('Could not encode the request as JSON: ' . json_last_error_msg());
        }

        $response = $this->http->post(
            $this->config->getBaseUrl() . '/' . $method,
            [
                'MerchantCode' => $this->config->getMerchantCode(),
                'Authorization' => $this->config->getAuthorizationHeader(),
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'User-Agent' => 'lidio-php-sdk/' . self::VERSION . ' PHP/' . PHP_VERSION,
            ],
            $json,
            $this->config->getTimeout(),
            $this->config->getConnectTimeout()
        );

        $data = json_decode($response->getBody(), true);
        if (!is_array($data)) {
            throw new ApiException(
                sprintf('Lidio returned a non-JSON response (HTTP %d) for %s.', $response->getStatus(), $method),
                $response->getStatus(),
                $response->getBody()
            );
        }

        // Lidio reports business errors in the "result" field; anything else with an error status is unexpected.
        if ($response->getStatus() >= 400 && !isset($data['result'])) {
            throw new ApiException(
                sprintf('Lidio returned HTTP %d for %s.', $response->getStatus(), $method),
                $response->getStatus(),
                $response->getBody()
            );
        }

        return $data;
    }
}
