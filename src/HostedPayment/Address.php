<?php

declare(strict_types=1);

namespace Lidio\HostedPayment;

/**
 * Invoice or delivery address.
 */
final class Address
{
    /** @var array<string, string> */
    private array $fields = [];

    public static function create(): self
    {
        return new self();
    }

    public function setContactName(string $value): self
    {
        return $this->set('contactName', $value);
    }

    public function setCountry(string $value): self
    {
        return $this->set('country', $value);
    }

    public function setCity(string $value): self
    {
        return $this->set('city', $value);
    }

    public function setTown(string $value): self
    {
        return $this->set('town', $value);
    }

    public function setDistrict(string $value): self
    {
        return $this->set('district', $value);
    }

    public function setAddress(string $value): self
    {
        return $this->set('address', $value);
    }

    public function setPostalCode(string $value): self
    {
        return $this->set('postalCode', $value);
    }

    public function setRegionOrState(string $value): self
    {
        return $this->set('regionOrState', $value);
    }

    public function setContactPhone(string $value): self
    {
        return $this->set('contactPhone', $value);
    }

    public function setContactEmail(string $value): self
    {
        return $this->set('contactEmail', $value);
    }

    /** Invoice address only. */
    public function setCompanyName(string $value): self
    {
        return $this->set('companyName', $value);
    }

    /** Invoice address only. */
    public function setTaxOffice(string $value): self
    {
        return $this->set('taxOffice', $value);
    }

    /** Invoice address only. */
    public function setTaxNumber(string $value): self
    {
        return $this->set('taxNumber', $value);
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return $this->fields;
    }

    private function set(string $key, string $value): self
    {
        $this->fields[$key] = $value;

        return $this;
    }
}
