<?php

declare(strict_types=1);

namespace Lidio\Tests\Integration;

use Lidio\Config;
use Lidio\HostedPayment\BasketItem;
use Lidio\HostedPayment\CardOptions;
use Lidio\HostedPayment\Customer;
use Lidio\HostedPayment\HostedPaymentRequest;
use Lidio\HostedPayment\ThreeDSecureMode;
use Lidio\LidioClient;
use Lidio\Support\OrderId;
use PHPUnit\Framework\TestCase;

/**
 * Talks to the real Lidio test environment. Skipped unless credentials are given:
 *
 *     LIDIO_MERCHANT_CODE=... LIDIO_API_KEY=... vendor/bin/phpunit --testsuite integration
 */
final class SandboxTest extends TestCase
{
    private LidioClient $client;

    protected function setUp(): void
    {
        $merchant = getenv('LIDIO_MERCHANT_CODE');
        $key = getenv('LIDIO_API_KEY');
        if (!$merchant || !$key) {
            self::markTestSkipped('Set LIDIO_MERCHANT_CODE and LIDIO_API_KEY to run sandbox tests.');
        }

        $this->client = new LidioClient(Config::test($merchant, $key));
    }

    public function testStartPaymentAndQueryStatus(): void
    {
        $orderId = OrderId::generate('SDK');

        $request = HostedPaymentRequest::create($orderId, 299.8)
            ->setCustomer(Customer::create()->setId('sdk-test')->setEmail('sdk-test@example.com')->setName('SDK Test')->setPhone('5551112233'))
            ->addBasketItem(BasketItem::create('Test item', 149.9, 2)->setItemType(BasketItem::TYPE_PHYSICAL))
            ->setCardOptions(CardOptions::create()->useInstallment()->setNewCardThreeDSecureMode(ThreeDSecureMode::MANDATORY))
            ->setDesign(HostedPaymentRequest::VIEW_COMPACT, 4)
            ->setReturnUrl('https://example.com/return')
            ->setClient('127.0.0.1', 'lidio-php-sdk integration test');

        $start = $this->client->startHostedPayment($request);

        self::assertTrue($start->isSuccess(), $start->getResult() . ' ' . $start->getResultMessage());
        self::assertStringStartsWith('https://', (string) $start->getRedirectUrl());

        $status = $this->client->getHostedPaymentStatus($orderId);

        self::assertTrue($status->isQuerySuccessful(), $status->getResult());
        self::assertSame('NewProcess', $status->getPaymentResult());
        self::assertTrue($status->isPending());
        self::assertTrue($status->matchesOrder($orderId, 299.8, 'TRY'));
    }

    public function testUnknownOrderIsNotFound(): void
    {
        $status = $this->client->getHostedPaymentStatus(OrderId::generate('NONE'));

        self::assertFalse($status->isQuerySuccessful());
        self::assertFalse($status->isPaid());
    }
}
