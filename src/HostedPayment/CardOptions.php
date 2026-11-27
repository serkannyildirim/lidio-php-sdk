<?php

declare(strict_types=1);

namespace Lidio\HostedPayment;

/**
 * "paymentInstrumentInfo.card" settings shared by all card based instruments,
 * plus the per-instrument settings for new cards and stored cards.
 */
final class CardOptions
{
    public const PROCESS_SALES = 'sales';

    private string $processType = self::PROCESS_SALES;
    /** @var array<string, bool> */
    private array $flags = [];
    /** @var array<string, mixed> */
    private array $newCard = [];
    /** @var array<string, mixed> */
    private array $storedCard = [];

    public static function create(): self
    {
        return new self();
    }

    /** Lidio "processType" of the card payment. Default: "sales". */
    public function setProcessType(string $processType): self
    {
        $this->processType = $processType;

        return $this;
    }

    public function useInstallment(bool $enabled = true): self
    {
        return $this->flag('useInstallment', $enabled);
    }

    public function useLoyaltyPoints(bool $enabled = true): self
    {
        return $this->flag('useLoyaltyPoints', $enabled);
    }

    public function rejectAmex(bool $reject = true): self
    {
        return $this->flag('noAmex', $reject);
    }

    public function rejectDebitCards(bool $reject = true): self
    {
        return $this->flag('noDebitCard', $reject);
    }

    public function rejectCreditCards(bool $reject = true): self
    {
        return $this->flag('noCreditCard', $reject);
    }

    public function rejectForeignCards(bool $reject = true): self
    {
        return $this->flag('noForeignCard', $reject);
    }

    /** ThreeDSecureMode::NONE, OPTIONAL or MANDATORY, for payments with a new card. */
    public function setNewCardThreeDSecureMode(string $mode): self
    {
        $this->newCard['threeDSecureMode'] = $mode;

        return $this;
    }

    public function setNewCardCvvRequired(bool $required = true): self
    {
        $this->newCard['noCvv'] = !$required;

        return $this;
    }

    /**
     * Offer to save the card ("cardSaveOffer", e.g. "PostPayment").
     * Lidio shows the offer only when both NewCard and StoredCard instruments are enabled.
     */
    public function setCardSaveOffer(string $offer, ?string $extraConsent = null): self
    {
        $this->newCard['cardSaveOffer'] = $offer;
        if ($extraConsent !== null) {
            $this->newCard['cardConsents'] = ['cardSaveExtraConsent1' => $extraConsent];
        }

        return $this;
    }

    /** ThreeDSecureMode::NONE, OPTIONAL or MANDATORY, for payments with a stored card. */
    public function setStoredCardThreeDSecureMode(string $mode): self
    {
        $this->storedCard['threeDSecureMode'] = $mode;

        return $this;
    }

    /**
     * @param string[] $methods e.g. ["OTP"] or ["CVV"]
     */
    public function setStoredCardVerificationMethods(array $methods): self
    {
        $this->storedCard['verificationMethods'] = array_values($methods);

        return $this;
    }

    public function setCustomerIsLoggedIn(bool $loggedIn = true): self
    {
        $this->storedCard['customerIsLoggedIn'] = $loggedIn;

        return $this;
    }

    public function hasCardSaveOffer(): bool
    {
        return isset($this->newCard['cardSaveOffer']) && $this->newCard['cardSaveOffer'] !== 'None';
    }

    /**
     * @return array<string, mixed>
     */
    public function getCommonFields(): array
    {
        return ['processType' => $this->processType] + $this->flags;
    }

    /**
     * @return array<string, mixed>
     */
    public function getNewCardFields(): array
    {
        return $this->newCard;
    }

    /**
     * @return array<string, mixed>
     */
    public function getStoredCardFields(): array
    {
        return $this->storedCard;
    }

    private function flag(string $name, bool $value): self
    {
        $this->flags[$name] = $value;

        return $this;
    }
}
