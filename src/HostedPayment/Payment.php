<?php

declare(strict_types=1);

namespace Lidio\HostedPayment;

/**
 * One entry of "paymentList".
 */
final class Payment
{
    /** @var array<string, mixed> */
    private array $raw;

    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(array $raw)
    {
        $this->raw = $raw;
    }

    public function getOrderId(): ?string
    {
        return $this->string('orderId');
    }

    public function getSystemTransId(): ?string
    {
        return $this->string('systemTransId');
    }

    public function isSuccess(): bool
    {
        return ($this->raw['isSuccess'] ?? false) === true;
    }

    public function isCancelled(): bool
    {
        return ($this->raw['isCancelled'] ?? false) === true;
    }

    public function isRefunded(): bool
    {
        return ($this->raw['isRefunded'] ?? false) === true;
    }

    public function getAmountRequested(): ?float
    {
        return isset($this->raw['amountRequested']) ? (float) $this->raw['amountRequested'] : null;
    }

    /** Charged amount; includes installment interest when an installment option was chosen. */
    public function getAmountProcessed(): ?float
    {
        return isset($this->raw['amountProcessed']) ? (float) $this->raw['amountProcessed'] : null;
    }

    public function getCurrency(): ?string
    {
        return $this->string('currency');
    }

    public function getInstallmentCount(): int
    {
        return (int) ($this->raw['installmentCount'] ?? 0);
    }

    public function getInstrumentType(): ?string
    {
        return $this->string('instrumentType');
    }

    public function getMaskedCardNumber(): ?string
    {
        $value = $this->raw['instrumentDetail']['card']['maskedCardNumber'] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function getCardBankName(): ?string
    {
        $value = $this->raw['instrumentDetail']['card']['cardBankName'] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    /** Raw bank message, e.g. "CVC2/4CSC HATALI". Do not show it to customers; use getMessage(). */
    public function getBankMessage(): ?string
    {
        $value = $this->raw['acquirerResultDetail']['pos']['message'] ?? null;

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    public function getResultCategoryCode(): ?string
    {
        $value = $this->raw['resultCategory']['categoryCode'] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * Customer friendly message recommended by Lidio.
     *
     * @param string $language "tr" or "en"
     */
    public function getMessage(string $language = 'tr'): ?string
    {
        $key = strtolower($language) === 'en' ? 'recommendedUIMessageEN' : 'recommendedUIMessageTR';
        $value = $this->raw['resultCategory'][$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    /** See {@see FraudControlResult}. Null when no fraud control is configured. */
    public function getFraudControlResult(): ?string
    {
        $value = $this->raw['fraudControlInfo']['fraudControlResult'] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    /** The payment was cancelled automatically by fraud control. */
    public function isAutoCancelledByFraudControl(): bool
    {
        return ($this->raw['fraudControlInfo']['isAutoCancelled'] ?? false) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }

    private function string(string $key): ?string
    {
        return isset($this->raw[$key]) && $this->raw[$key] !== '' ? (string) $this->raw[$key] : null;
    }
}
