<?php

declare(strict_types=1);

namespace Lidio\Support;

/**
 * Order id helpers.
 *
 * Lidio rules (StartHostedPaymentProcess documentation):
 * - must be unique for successful transactions of the same process type,
 * - if OrderId validation is active for the merchant: only a-z, A-Z, 0-9 and "_", max 20 characters,
 * - Garanti VPOS does not accept "-", Yapı Kredi VPOS allows max 20 characters,
 * - values longer than 32 characters are trimmed by Lidio.
 *
 * {@see OrderId::generate()} produces ids that satisfy the strictest of these rules.
 */
final class OrderId
{
    public const MAX_LENGTH = 32;
    public const SAFE_MAX_LENGTH = 20;

    private function __construct()
    {
    }

    /**
     * Generates a unique, 20 character id such as "ORD2611271715206416".
     *
     * @param string $prefix up to 6 letters/digits
     */
    public static function generate(string $prefix = 'ORD'): string
    {
        if (!preg_match('/^[A-Za-z0-9]{0,6}$/', $prefix)) {
            throw new \InvalidArgumentException('Order id prefix may contain up to 6 letters or digits.');
        }

        $id = $prefix . date('ymdHis');
        while (strlen($id) < self::SAFE_MAX_LENGTH) {
            $id .= (string) random_int(0, 9);
        }

        return $id;
    }

    /**
     * True for ids Lidio accepts on every bank (letters, digits, "_", max 20 characters).
     */
    public static function isSafe(string $orderId): bool
    {
        return preg_match('/^[A-Za-z0-9_]{1,' . self::SAFE_MAX_LENGTH . '}$/', $orderId) === 1;
    }

    /**
     * True for ids this SDK sends to Lidio (letters, digits, "_" and "-", max 32 characters).
     */
    public static function isValid(string $orderId): bool
    {
        return preg_match('/^[A-Za-z0-9_-]{1,' . self::MAX_LENGTH . '}$/', $orderId) === 1;
    }
}
