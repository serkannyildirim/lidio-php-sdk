<?php

declare(strict_types=1);

namespace Lidio\Tests\Unit;

use Lidio\HostedPayment\ReturnParameters;
use Lidio\Support\Amount;
use Lidio\Support\OrderId;
use PHPUnit\Framework\TestCase;

final class SupportTest extends TestCase
{
    public function testGeneratedOrderIdsAreSafeAndUnique(): void
    {
        $ids = [];
        for ($i = 0; $i < 200; $i++) {
            $id = OrderId::generate('SHOP');
            self::assertTrue(OrderId::isSafe($id), $id);
            self::assertSame(20, strlen($id));
            $ids[$id] = true;
        }

        self::assertGreaterThan(190, count($ids));
    }

    public function testOrderIdPrefixIsValidated(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        OrderId::generate('TOO-LONG-PREFIX');
    }

    public function testOrderIdRules(): void
    {
        self::assertTrue(OrderId::isValid('ORD-1_a'));
        self::assertFalse(OrderId::isSafe('ORD-1'));
        self::assertFalse(OrderId::isValid('../etc'));
        self::assertFalse(OrderId::isValid(''));
    }

    public function testAmountHelpers(): void
    {
        self::assertSame(29980, Amount::toMinorUnits(299.8));
        self::assertSame(29980, Amount::toMinorUnits('299.80'));
        self::assertTrue(Amount::equals(0.1 + 0.2, 0.3));
        self::assertTrue(Amount::hasValidPrecision(149.9));
        self::assertTrue(Amount::hasValidPrecision(100));
        self::assertFalse(Amount::hasValidPrecision(1.005));
    }

    public function testReturnParameters(): void
    {
        $params = ReturnParameters::fromArray([
            'Result' => 'Success',
            'OrderId' => 'ORD1',
            'SystemTransId' => '201045364',
            'InstallmentCount' => '0',
            'MerchantProcessId' => '',
            'Nested' => ['x'],
        ]);

        self::assertTrue($params->hasOrderId());
        self::assertSame('ORD1', $params->getOrderId());
        self::assertSame('201045364', $params->getSystemTransId());
        self::assertSame('Success', $params->getResult());
        self::assertSame(0, $params->getInstallmentCount());
        self::assertNull($params->getMerchantProcessId());
        self::assertArrayNotHasKey('nested', $params->all());
    }
}
