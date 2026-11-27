<?php

declare(strict_types=1);

use Lidio\Support\OrderId;

/**
 * Tiny JSON-file order store for the examples. Use a database table in a real shop and make the
 * status update atomic (e.g. UPDATE ... WHERE status <> 'paid').
 */
final class FileOrderStore
{
    private string $dir;

    public function __construct(string $dir)
    {
        $this->dir = $dir;
    }

    /**
     * @param array<string, mixed> $order must contain "id"
     */
    public function save(array $order): void
    {
        if (!is_dir($this->dir) && !mkdir($this->dir, 0770, true) && !is_dir($this->dir)) {
            throw new RuntimeException('Cannot create ' . $this->dir);
        }
        file_put_contents($this->path($order['id']), json_encode($order, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $orderId): ?array
    {
        if (!OrderId::isValid($orderId) || !is_file($this->path($orderId))) {
            return null;
        }
        $order = json_decode((string) file_get_contents($this->path($orderId)), true);

        return is_array($order) ? $order : null;
    }

    /**
     * @param array<string, mixed> $changes
     *
     * @return array<string, mixed>
     */
    public function update(string $orderId, array $changes): array
    {
        $order = array_merge((array) $this->find($orderId), $changes, ['updatedAt' => date('c')]);
        $this->save($order);

        return $order;
    }

    private function path(string $orderId): string
    {
        if (!OrderId::isValid($orderId)) {
            throw new InvalidArgumentException('Invalid order id.');
        }

        return $this->dir . '/' . $orderId . '.json';
    }
}
