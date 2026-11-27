<?php

declare(strict_types=1);

namespace Lidio\Notification;

use Lidio\HostedPayment\PaymentDetails;

/**
 * A payment notification posted by Lidio to your notification URL.
 *
 * Lidio sends notifications after hosted payments and after fraud checks. Treat a notification
 * as a trigger: confirm the payment with LidioClient::getHostedPaymentStatus() before fulfilling
 * the order, and make your handler idempotent because the same notification can arrive again.
 *
 * @see https://developer.lidio.com/docs/api-documentation/ffdd976068416-payment-notification
 */
final class Notification extends PaymentDetails
{
    private bool $verified;

    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(array $raw, bool $verified)
    {
        parent::__construct($raw);
        $this->verified = $verified;
    }

    /** True when the "ParametersHash" signature was checked and matched. */
    public function isVerified(): bool
    {
        return $this->verified;
    }

    public function getAction(): ?string
    {
        $value = $this->raw['action'] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
