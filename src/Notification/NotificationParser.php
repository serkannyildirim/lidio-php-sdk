<?php

declare(strict_types=1);

namespace Lidio\Notification;

use Lidio\Exception\InvalidSignatureException;
use Lidio\Exception\LidioException;

/**
 * Verifies and parses Lidio payment notifications.
 *
 * Signature (Lidio documentation): the "ParametersHash" header equals
 * Base64( SHA256( RawRequestBody + ApiPassword ) ).
 *
 * Supported body formats: JSON, and form-encoded "DATA=<json>". XML notifications are not
 * supported; ask Lidio to send JSON.
 */
final class NotificationParser
{
    public const SIGNATURE_HEADER = 'ParametersHash';

    private string $apiPassword;

    public function __construct(string $apiPassword)
    {
        if ($apiPassword === '') {
            throw new \InvalidArgumentException('An API password is required to verify notifications.');
        }
        $this->apiPassword = $apiPassword;
    }

    public static function computeSignature(string $rawBody, string $apiPassword): string
    {
        return base64_encode(hash('sha256', $rawBody . $apiPassword, true));
    }

    /**
     * Verifies the signature and parses the notification.
     *
     * @param string      $rawBody   the unmodified request body, e.g. file_get_contents('php://input')
     * @param string|null $signature the "ParametersHash" header, see {@see self::signatureFromServer()}
     *
     * @throws InvalidSignatureException when the signature is missing or wrong
     * @throws LidioException            when the body cannot be parsed
     */
    public function parse(string $rawBody, ?string $signature): Notification
    {
        if ($signature === null || $signature === '') {
            throw new InvalidSignatureException('The notification has no ParametersHash header.');
        }
        if (!hash_equals(self::computeSignature($rawBody, $this->apiPassword), trim($signature))) {
            throw new InvalidSignatureException('The notification ParametersHash does not match the body.');
        }

        return new Notification(self::decodeBody($rawBody), true);
    }

    /**
     * Parses a notification WITHOUT checking its signature. Only for local testing;
     * never use it in production.
     */
    public static function parseUnverified(string $rawBody): Notification
    {
        return new Notification(self::decodeBody($rawBody), false);
    }

    /**
     * Reads the "ParametersHash" header from a $_SERVER style array.
     *
     * @param array<string, mixed> $server
     */
    public static function signatureFromServer(array $server): ?string
    {
        $value = $server['HTTP_PARAMETERSHASH'] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * Reads the "ParametersHash" header from a header map (case-insensitive), e.g. getallheaders()
     * or a PSR-7 request's getHeaders().
     *
     * @param array<string, string|string[]> $headers
     */
    public static function signatureFromHeaders(array $headers): ?string
    {
        foreach ($headers as $name => $value) {
            if (strcasecmp((string) $name, self::SIGNATURE_HEADER) === 0) {
                $value = is_array($value) ? (string) reset($value) : (string) $value;

                return $value !== '' ? $value : null;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private static function decodeBody(string $rawBody): array
    {
        $data = json_decode($rawBody, true);

        if (!is_array($data)) {
            parse_str($rawBody, $form);
            if (isset($form['DATA']) && is_string($form['DATA'])) {
                $data = json_decode($form['DATA'], true);
            }
        }

        if (!is_array($data)) {
            throw new LidioException('The notification body is not JSON or DATA=<json>. Ask Lidio to send JSON notifications.');
        }

        return $data;
    }
}
