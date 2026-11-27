<?php

declare(strict_types=1);

namespace Lidio\HostedPayment;

/**
 * "customerInfo" of a hosted payment request.
 */
final class Customer
{
    private ?string $customerId = null;
    private ?string $email = null;
    private ?string $name = null;
    private ?string $phone = null;
    private ?string $tcknVkn = null;
    private ?string $groupName = null;

    public static function create(): self
    {
        return new self();
    }

    /** Id of the customer in your system (often the e-mail address). */
    public function setId(string $customerId): self
    {
        $this->customerId = $customerId;

        return $this;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;

        return $this;
    }

    /** Name and surname. */
    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    /** Mobile phone: "5xxxxxxxxx" for Turkish numbers or "+<country code><number>". */
    public function setPhone(string $phone): self
    {
        $this->phone = $phone;

        return $this;
    }

    /** Turkish identity number (TCKN) or tax number (VKN). */
    public function setTcknVkn(string $tcknVkn): self
    {
        $this->tcknVkn = $tcknVkn;

        return $this;
    }

    public function setGroupName(string $groupName): self
    {
        $this->groupName = $groupName;

        return $this;
    }

    /**
     * @return string[] validation errors
     */
    public function validate(): array
    {
        $errors = [];
        if ($this->email !== null && filter_var($this->email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Customer e-mail is not a valid address.';
        }
        if ($this->phone !== null && !preg_match('/^(5\d{9}|\+\d{10,15})$/', $this->phone)) {
            $errors[] = 'Customer phone must be "5xxxxxxxxx" or "+<country code><number>".';
        }

        return $errors;
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return array_filter([
            'customerId' => $this->customerId,
            'email' => $this->email,
            'name' => $this->name,
            'phone' => $this->phone,
            'tcknVkn' => $this->tcknVkn,
            'customerGroupName' => $this->groupName,
        ], static function ($value): bool {
            return $value !== null;
        });
    }
}
