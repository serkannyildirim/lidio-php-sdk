<?php

declare(strict_types=1);

namespace Lidio\HostedPayment;

use Lidio\Exception\ValidationException;
use Lidio\Support\Amount;
use Lidio\Support\OrderId;

/**
 * Request body of the "StartHostedPaymentProcess" method.
 *
 * @see https://developer.lidio.com/docs/api-documentation/5bc127dfcf366-start-hosted-payment-process
 */
final class HostedPaymentRequest
{
    public const VIEW_FULL = 'Full';
    public const VIEW_MEDIUM = 'Medium';
    public const VIEW_COMPACT = 'Compact';

    public const CURRENCIES = ['TRY', 'USD', 'EUR', 'GBP', 'CHF', 'AED', 'SEK', 'RUB', 'NOK', 'KWD', 'KZT', 'JPY', 'DKK'];

    private string $orderId;
    private float $totalAmount;
    private string $currency;
    private ?Customer $customer = null;
    private ?Address $invoiceAddress = null;
    private ?Address $deliveryAddress = null;
    /** @var BasketItem[] */
    private array $basketItems = [];
    /** @var string[] */
    private array $instruments = [];
    /** @var array<string, array<string, mixed>> */
    private array $instrumentInfo = [];
    private ?CardOptions $cardOptions = null;
    private ?string $viewType = null;
    private ?int $designType = null;
    private ?string $returnUrl = null;
    private ?string $notificationUrl = null;
    private ?string $clientIp = null;
    private ?string $clientUserAgent = null;
    /** @var array<string, mixed> */
    private array $fields = [];
    /** @var array<string, string> */
    private array $customParameters = [];

    public function __construct(string $orderId, float $totalAmount, string $currency = 'TRY')
    {
        $this->orderId = $orderId;
        $this->totalAmount = $totalAmount;
        $this->currency = strtoupper($currency);
    }

    public static function create(string $orderId, float $totalAmount, string $currency = 'TRY'): self
    {
        return new self($orderId, $totalAmount, $currency);
    }

    public function getOrderId(): string
    {
        return $this->orderId;
    }

    public function getTotalAmount(): float
    {
        return $this->totalAmount;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function setCustomer(Customer $customer): self
    {
        $this->customer = $customer;

        return $this;
    }

    public function setInvoiceAddress(Address $address): self
    {
        $this->invoiceAddress = $address;

        return $this;
    }

    public function setDeliveryAddress(Address $address): self
    {
        $this->deliveryAddress = $address;

        return $this;
    }

    public function addBasketItem(BasketItem $item): self
    {
        $this->basketItems[] = $item;

        return $this;
    }

    /**
     * Enables a payment instrument (see {@see PaymentInstrument}). The first call replaces the
     * default (NewCard only).
     *
     * @param array<string, mixed> $info instrument specific details, e.g. ['paymentSecurity' => 'NoneThreeD']
     *                                   for BKMExpress. Instruments without details are sent as {}.
     */
    public function addPaymentInstrument(string $instrument, array $info = []): self
    {
        if (!in_array($instrument, $this->instruments, true)) {
            $this->instruments[] = $instrument;
        }
        if ($info !== []) {
            $this->instrumentInfo[$instrument] = $info;
        }

        return $this;
    }

    public function setCardOptions(CardOptions $options): self
    {
        $this->cardOptions = $options;

        return $this;
    }

    /**
     * @param string $viewType HostedPaymentRequest::VIEW_FULL, VIEW_MEDIUM or VIEW_COMPACT
     */
    public function setDesign(string $viewType, int $designType = 0): self
    {
        $this->viewType = $viewType;
        $this->designType = $designType;

        return $this;
    }

    /** Where Lidio sends the customer's browser after the payment. */
    public function setReturnUrl(string $url): self
    {
        $this->returnUrl = $url;

        return $this;
    }

    /** Where Lidio posts the server-to-server payment notification. Must be publicly reachable. */
    public function setNotificationUrl(string $url): self
    {
        $this->notificationUrl = $url;

        return $this;
    }

    public function setClient(string $ip, ?string $userAgent = null): self
    {
        $this->clientIp = $ip;
        $this->clientUserAgent = $userAgent;

        return $this;
    }

    /** Your own process id; Lidio returns it in responses, the return URL and notifications. */
    public function setMerchantProcessId(string $id): self
    {
        return $this->setField('merchantProcessId', $id);
    }

    public function setMerchantCustomField(string $value): self
    {
        return $this->setField('merchantCustomField', $value);
    }

    /** UI language, e.g. "tr" or "en". */
    public function setLanguage(string $language): self
    {
        return $this->setField('language', $language);
    }

    public function setGroupCode(string $groupCode): self
    {
        return $this->setField('groupCode', $groupCode);
    }

    /**
     * Adds an entry to "customParameters" (sent as "Key:Value,Key:Value"), e.g. ('Lang', 'En').
     */
    public function setCustomParameter(string $key, string $value): self
    {
        $this->customParameters[$key] = $value;

        return $this;
    }

    /**
     * Sets any other top-level field documented by Lidio that has no dedicated setter
     * (e.g. "subscriptionConfig", "partialPayment", "paymentConsents").
     *
     * @param mixed $value
     */
    public function setField(string $field, $value): self
    {
        $this->fields[$field] = $value;

        return $this;
    }

    /**
     * Total of the basket items in minor units, or null when there are no basket items.
     */
    public function getBasketTotalMinorUnits(): ?int
    {
        if ($this->basketItems === []) {
            return null;
        }

        $total = 0;
        foreach ($this->basketItems as $item) {
            $total += $item->getTotalMinorUnits();
        }

        return $total;
    }

    /**
     * @return string[] validation errors; empty when the request is valid
     */
    public function validate(): array
    {
        $errors = [];

        if (!OrderId::isValid($this->orderId)) {
            $errors[] = 'Order id must be 1-32 characters of letters, digits, "_" or "-".';
        }
        if ($this->totalAmount <= 0 || !Amount::hasValidPrecision($this->totalAmount)) {
            $errors[] = 'Total amount must be greater than zero with at most 2 decimals.';
        }
        if (!in_array($this->currency, self::CURRENCIES, true)) {
            $errors[] = sprintf('Currency "%s" is not supported by Lidio.', $this->currency);
        }
        if ($this->customer === null) {
            $errors[] = 'Customer is required.';
        } else {
            $errors = array_merge($errors, $this->customer->validate());
        }
        foreach ($this->getInstruments() as $instrument) {
            if (!PaymentInstrument::isKnown($instrument)) {
                $errors[] = sprintf('Unknown payment instrument "%s".', $instrument);
            }
        }
        foreach (['returnUrl' => $this->returnUrl, 'notificationUrl' => $this->notificationUrl] as $name => $url) {
            if ($url !== null && !preg_match('#^https?://#i', $url)) {
                $errors[] = sprintf('%s must be an absolute http(s) URL.', $name);
            }
        }
        foreach ($this->basketItems as $item) {
            $errors = array_merge($errors, $item->validate());
        }
        $basketTotal = $this->getBasketTotalMinorUnits();
        if ($basketTotal !== null && $basketTotal !== Amount::toMinorUnits($this->totalAmount)) {
            $errors[] = sprintf(
                'Basket total (%s) does not match the total amount (%s).',
                number_format($basketTotal / 100, 2, '.', ''),
                number_format($this->totalAmount, 2, '.', '')
            );
        }

        return $errors;
    }

    /**
     * @throws ValidationException
     *
     * @return array<string, mixed> the JSON body sent to Lidio
     */
    public function toArray(): array
    {
        $errors = $this->validate();
        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        $body = [
            'orderId' => $this->orderId,
            'totalAmount' => round($this->totalAmount, 2),
            'currency' => $this->currency,
            'customerInfo' => $this->customer !== null ? $this->customer->toArray() : [],
            'paymentInstruments' => $this->getInstruments(),
            'paymentInstrumentInfo' => $this->buildInstrumentInfo(),
        ];

        if ($this->viewType !== null) {
            $body['uiDesignInfo'] = ['viewType' => $this->viewType, 'designType' => (int) $this->designType];
        }
        if ($this->basketItems !== []) {
            $body['basketItems'] = array_map(static function (BasketItem $item): array {
                return $item->toArray();
            }, $this->basketItems);
        }
        if ($this->invoiceAddress !== null) {
            $body['invoiceAddress'] = $this->invoiceAddress->toArray();
        }
        if ($this->deliveryAddress !== null) {
            $body['deliveryAddress'] = $this->deliveryAddress->toArray();
        }
        if ($this->returnUrl !== null) {
            $body['returnUrl'] = $this->returnUrl;
        }
        if ($this->notificationUrl !== null) {
            $body['notificationUrl'] = $this->notificationUrl;
        }
        if ($this->clientIp !== null) {
            $body['clientIp'] = $this->clientIp;
        }
        if ($this->clientUserAgent !== null) {
            $body['clientUserAgent'] = $this->clientUserAgent;
        }
        if ($this->customParameters !== []) {
            $pairs = [];
            foreach ($this->customParameters as $key => $value) {
                $pairs[] = $key . ':' . $value;
            }
            $body['customParameters'] = implode(',', $pairs);
        }

        return array_replace($body, $this->fields);
    }

    /**
     * @return string[]
     */
    private function getInstruments(): array
    {
        return $this->instruments !== [] ? $this->instruments : [PaymentInstrument::NEW_CARD];
    }

    /**
     * Builds "paymentInstrumentInfo": every enabled instrument gets an entry at its documented path.
     *
     * @return array<string, mixed>
     */
    private function buildInstrumentInfo(): array
    {
        $info = [];
        $instruments = $this->getInstruments();
        $hasCardInstrument = false;

        foreach ($instruments as $instrument) {
            $path = PaymentInstrument::INFO_PATHS[$instrument];
            $details = $this->instrumentInfo[$instrument] ?? [];

            if ($instrument === PaymentInstrument::NEW_CARD && $this->cardOptions !== null) {
                $details = array_replace($this->cardOptions->getNewCardFields(), $details);
            }
            if ($instrument === PaymentInstrument::STORED_CARD && $this->cardOptions !== null) {
                $details = array_replace($this->cardOptions->getStoredCardFields(), $details);
            }

            $value = $details !== [] ? $details : new \stdClass();
            if ($path[0] === 'card') {
                $hasCardInstrument = true;
                $info['card'][$path[1]] = $value;
            } else {
                $info[$path[0]] = $value;
            }
        }

        if ($hasCardInstrument) {
            $common = ($this->cardOptions ?? new CardOptions())->getCommonFields();
            $info['card'] = $common + $info['card'];
        }

        return $info;
    }
}
