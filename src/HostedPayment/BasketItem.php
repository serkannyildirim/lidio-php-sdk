<?php

declare(strict_types=1);

namespace Lidio\HostedPayment;

use Lidio\Support\Amount;

/**
 * One line of "basketItems".
 */
final class BasketItem
{
    public const TYPE_PHYSICAL = 'Physical';
    public const TYPE_VIRTUAL = 'Virtual';

    private string $name;
    private int $quantity;
    private float $unitPrice;
    private ?string $id = null;
    private ?string $itemType = null;
    /** @var array<string, string> */
    private array $categories = [];
    /** @var array<string, mixed> */
    private array $extra = [];

    public function __construct(string $name, float $unitPrice, int $quantity = 1)
    {
        $this->name = $name;
        $this->unitPrice = $unitPrice;
        $this->quantity = $quantity;
    }

    public static function create(string $name, float $unitPrice, int $quantity = 1): self
    {
        return new self($name, $unitPrice, $quantity);
    }

    /** Your product id ("itemIdGivenByMerchant"). */
    public function setId(string $id): self
    {
        $this->id = $id;

        return $this;
    }

    /** BasketItem::TYPE_PHYSICAL or BasketItem::TYPE_VIRTUAL */
    public function setItemType(string $itemType): self
    {
        $this->itemType = $itemType;

        return $this;
    }

    public function setCategories(string $category1, ?string $category2 = null, ?string $category3 = null): self
    {
        $this->categories = array_filter([
            'category1' => $category1,
            'category2' => $category2,
            'category3' => $category3,
        ], static function ($value): bool {
            return $value !== null;
        });

        return $this;
    }

    /**
     * Any other documented basket item field, e.g. "criticalCategory" or "marketplace".
     *
     * @param mixed $value
     */
    public function setExtra(string $field, $value): self
    {
        $this->extra[$field] = $value;

        return $this;
    }

    public function getTotalMinorUnits(): int
    {
        return Amount::toMinorUnits($this->unitPrice) * $this->quantity;
    }

    /**
     * @return string[]
     */
    public function validate(): array
    {
        $errors = [];
        if (trim($this->name) === '') {
            $errors[] = 'Basket item name must not be empty.';
        }
        if ($this->quantity < 1) {
            $errors[] = sprintf('Basket item "%s" quantity must be at least 1.', $this->name);
        }
        if ($this->unitPrice < 0 || !Amount::hasValidPrecision($this->unitPrice)) {
            $errors[] = sprintf('Basket item "%s" unit price must be positive with at most 2 decimals.', $this->name);
        }

        return $errors;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $item = [
            'name' => $this->name,
            'quantity' => $this->quantity,
            'unitPrice' => round($this->unitPrice, 2),
        ] + $this->categories;

        if ($this->id !== null) {
            $item['itemIdGivenByMerchant'] = $this->id;
        }
        if ($this->itemType !== null) {
            $item['itemType'] = $this->itemType;
        }

        return $item + $this->extra;
    }
}
