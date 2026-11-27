<?php

declare(strict_types=1);

namespace Lidio\HostedPayment;

use Lidio\Support\Amount;

/**
 * Payment information shared by {@see PaymentStatusResponse} and {@see \Lidio\Notification\Notification}:
 * "paymentResult", "processInfo" and "paymentList".
 */
abstract class PaymentDetails
{
    /** @var array<string, mixed> */
    protected array $raw;
    /** @var Payment[] */
    private array $payments = [];

    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(array $raw)
    {
        $this->raw = $raw;
        if (isset($raw['paymentList']) && is_array($raw['paymentList'])) {
            foreach ($raw['paymentList'] as $payment) {
                if (is_array($payment)) {
                    $this->payments[] = new Payment($payment);
                }
            }
        }
    }

    /** See {@see PaymentResult}. */
    public function getPaymentResult(): string
    {
        return (string) ($this->raw['paymentResult'] ?? '');
    }

    public function getOrderId(): ?string
    {
        $value = $this->raw['processInfo']['orderId'] ?? null;
        if (($value === null || $value === '') && isset($this->payments[0])) {
            return $this->payments[0]->getOrderId();
        }

        return $value !== null && $value !== '' ? (string) $value : null;
    }

    public function getMerchantProcessId(): ?string
    {
        $value = $this->raw['processInfo']['merchantProcessId'] ?? null;

        return $value !== null && $value !== '' ? (string) $value : null;
    }

    /** The amount the payment was started with (without installment interest). */
    public function getTotalAmountRequested(): ?float
    {
        $value = $this->raw['processInfo']['totalAmountRequested'] ?? null;
        if ($value === null && isset($this->payments[0])) {
            return $this->payments[0]->getAmountRequested();
        }

        return $value !== null ? (float) $value : null;
    }

    /** The charged amount; may include installment interest. */
    public function getTotalAmountProcessed(): ?float
    {
        $value = $this->raw['processInfo']['totalAmountProcessed'] ?? null;
        if ($value === null && isset($this->payments[0])) {
            return $this->payments[0]->getAmountProcessed();
        }

        return $value !== null ? (float) $value : null;
    }

    /**
     * @return Payment[]
     */
    public function getPayments(): array
    {
        return $this->payments;
    }

    /** The first (usually the only) payment. */
    public function getPayment(): ?Payment
    {
        return $this->payments[0] ?? null;
    }

    public function getSystemTransId(): ?string
    {
        return $this->getPayment() !== null ? $this->getPayment()->getSystemTransId() : null;
    }

    public function isAutoCancelledByFraudControl(): bool
    {
        foreach ($this->payments as $payment) {
            if ($payment->isAutoCancelledByFraudControl()) {
                return true;
            }
        }

        return false;
    }

    /** See {@see FraudControlResult}. */
    public function getFraudControlResult(): ?string
    {
        return $this->getPayment() !== null ? $this->getPayment()->getFraudControlResult() : null;
    }

    /**
     * True when this payment belongs to the given order and was started with the given amount
     * and currency. Always check this before fulfilling an order.
     *
     * The requested amount is compared, not the processed one, because the processed amount
     * includes installment interest chosen by the customer.
     */
    public function matchesOrder(string $orderId, float $amount, string $currency = 'TRY'): bool
    {
        if ($this->getOrderId() !== $orderId) {
            return false;
        }

        $requested = $this->getTotalAmountRequested();
        if ($requested === null || !Amount::equals($requested, $amount)) {
            return false;
        }

        $payment = $this->getPayment();
        $paymentCurrency = $payment !== null ? $payment->getCurrency() : null;

        return $paymentCurrency === null || strtoupper($paymentCurrency) === strtoupper($currency);
    }

    /**
     * Customer friendly message (Lidio's recommendation) with a generic fallback.
     */
    public function getMessage(string $language = 'tr'): string
    {
        $payment = $this->getPayment();
        $message = $payment !== null ? $payment->getMessage($language) : null;
        if ($message !== null) {
            return $message;
        }

        $resultMessage = (string) ($this->raw['resultMessage'] ?? '');

        return $resultMessage !== '' ? $resultMessage : $this->getPaymentResult();
    }

    /**
     * @return array<string, mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
