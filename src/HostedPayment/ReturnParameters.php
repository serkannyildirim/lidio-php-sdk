<?php

declare(strict_types=1);

namespace Lidio\HostedPayment;

/**
 * Query string parameters Lidio adds to the return URL after the payment.
 *
 * WARNING: these values come from the customer's browser and can be changed.
 * Use them only to find the order, then confirm the payment with
 * {@see \Lidio\LidioClient::getHostedPaymentStatus()}.
 */
final class ReturnParameters
{
    /** @var array<string, string> */
    private array $params;

    /**
     * @param array<string, mixed> $query usually $_GET
     */
    public function __construct(array $query)
    {
        $params = [];
        foreach ($query as $key => $value) {
            if (is_scalar($value)) {
                $params[strtolower((string) $key)] = trim((string) $value);
            }
        }
        $this->params = $params;
    }

    /**
     * @param array<string, mixed> $query
     */
    public static function fromArray(array $query): self
    {
        return new self($query);
    }

    public function hasOrderId(): bool
    {
        return $this->getOrderId() !== null;
    }

    public function getOrderId(): ?string
    {
        return $this->get('orderid');
    }

    public function getSystemTransId(): ?string
    {
        return $this->get('systemtransid');
    }

    /** Unverified result, see {@see PaymentResult}. */
    public function getResult(): ?string
    {
        return $this->get('result');
    }

    public function getMerchantProcessId(): ?string
    {
        return $this->get('merchantprocessid');
    }

    public function getInstallmentCount(): ?int
    {
        $value = $this->get('installmentcount');

        return $value !== null ? (int) $value : null;
    }

    public function getPaymentOption(): ?string
    {
        return $this->get('paymentoption');
    }

    /**
     * @return array<string, string> all parameters with lower-cased keys
     */
    public function all(): array
    {
        return $this->params;
    }

    private function get(string $key): ?string
    {
        return isset($this->params[$key]) && $this->params[$key] !== '' ? $this->params[$key] : null;
    }
}
