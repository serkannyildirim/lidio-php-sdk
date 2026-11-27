<?php

declare(strict_types=1);

namespace Lidio\HostedPayment;

/**
 * Response of "StartHostedPaymentProcess".
 *
 * Possible results: Success, InvalidPhone, InvalidEmail, InvalidCustomerID, InvalidAmount,
 * InvalidReturnURL, InvalidOrderId, InvalidCredential, SystemError.
 */
final class StartHostedPaymentResponse
{
    public const RESULT_SUCCESS = 'Success';

    /** @var array<string, mixed> */
    private array $raw;

    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(array $raw)
    {
        $this->raw = $raw;
    }

    public function isSuccess(): bool
    {
        return $this->getResult() === self::RESULT_SUCCESS && $this->getRedirectUrl() !== null;
    }

    public function getResult(): string
    {
        return (string) ($this->raw['result'] ?? '');
    }

    public function getResultMessage(): string
    {
        return (string) ($this->raw['resultMessage'] ?? '');
    }

    /**
     * URL of the Lidio payment page. Redirect the customer (or load it in an iframe)
     * within 5 minutes; afterwards it expires.
     */
    public function getRedirectUrl(): ?string
    {
        $url = $this->raw['redirectURL'] ?? null;

        return is_string($url) && $url !== '' ? $url : null;
    }

    public function getOrderId(): ?string
    {
        return isset($this->raw['orderId']) ? (string) $this->raw['orderId'] : null;
    }

    public function getSystemTransId(): ?string
    {
        return isset($this->raw['systemTransId']) ? (string) $this->raw['systemTransId'] : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
