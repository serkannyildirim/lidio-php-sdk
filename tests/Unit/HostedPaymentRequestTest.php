<?php

declare(strict_types=1);

namespace Lidio\Tests\Unit;

use Lidio\Exception\ValidationException;
use Lidio\HostedPayment\Address;
use Lidio\HostedPayment\BasketItem;
use Lidio\HostedPayment\CardOptions;
use Lidio\HostedPayment\Customer;
use Lidio\HostedPayment\HostedPaymentRequest;
use Lidio\HostedPayment\PaymentInstrument;
use Lidio\HostedPayment\ThreeDSecureMode;
use PHPUnit\Framework\TestCase;

final class HostedPaymentRequestTest extends TestCase
{
    private function minimal(float $amount = 149.9): HostedPaymentRequest
    {
        return HostedPaymentRequest::create('ORD123', $amount)
            ->setCustomer(Customer::create()->setId('c1')->setEmail('jane@example.com')->setPhone('5551112233'));
    }

    public function testMinimalRequestDefaultsToNewCard(): void
    {
        $body = $this->minimal()->toArray();

        self::assertSame('ORD123', $body['orderId']);
        self::assertSame(149.9, $body['totalAmount']);
        self::assertSame('TRY', $body['currency']);
        self::assertSame(['NewCard'], $body['paymentInstruments']);
        self::assertSame('sales', $body['paymentInstrumentInfo']['card']['processType']);
        self::assertInstanceOf(\stdClass::class, $body['paymentInstrumentInfo']['card']['newCard']);
    }

    public function testFieldTypesMatchTheDocumentation(): void
    {
        $body = $this->minimal(100)
            ->setDesign(HostedPaymentRequest::VIEW_COMPACT, 4)
            ->setCardOptions(
                CardOptions::create()
                    ->useInstallment()
                    ->rejectAmex()
                    ->setNewCardThreeDSecureMode(ThreeDSecureMode::MANDATORY)
                    ->setNewCardCvvRequired()
            )
            ->toArray();

        $json = json_encode($body, JSON_PRESERVE_ZERO_FRACTION);

        self::assertStringContainsString('"totalAmount":100.0', $json);
        self::assertStringContainsString('"designType":4', $json);
        self::assertStringContainsString('"useInstallment":true', $json);
        self::assertStringContainsString('"noAmex":true', $json);
        self::assertStringContainsString('"noCvv":false', $json);
        self::assertStringContainsString('"threeDSecureMode":"Mandatory"', $json);
    }

    public function testInstrumentsAreNestedAtDocumentedPaths(): void
    {
        $body = $this->minimal()
            ->addPaymentInstrument(PaymentInstrument::NEW_CARD)
            ->addPaymentInstrument(PaymentInstrument::STORED_CARD)
            ->addPaymentInstrument(PaymentInstrument::BKM_EXPRESS, ['paymentSecurity' => 'NoneThreeD'])
            ->addPaymentInstrument(PaymentInstrument::GARANTI_PAY)
            ->addPaymentInstrument(PaymentInstrument::WIRE_TRANSFER)
            ->setCardOptions(
                CardOptions::create()
                    ->setStoredCardVerificationMethods(['OTP'])
                    ->setCustomerIsLoggedIn()
            )
            ->toArray();

        $info = $body['paymentInstrumentInfo'];
        self::assertSame(['NewCard', 'StoredCard', 'BKMExpress', 'GarantiPay', 'WireTransfer'], $body['paymentInstruments']);
        self::assertSame(['OTP'], $info['card']['storedCard']['verificationMethods']);
        self::assertTrue($info['card']['storedCard']['customerIsLoggedIn']);
        self::assertSame(['paymentSecurity' => 'NoneThreeD'], $info['card']['bkmExpress']);
        self::assertInstanceOf(\stdClass::class, $info['card']['garantiPay']);
        self::assertInstanceOf(\stdClass::class, $info['wireTransfer']);
        self::assertArrayNotHasKey('GarantiPay', $info['card']);
    }

    public function testBasketAddressesAndOptionalFields(): void
    {
        $address = Address::create()->setContactName('Jane Doe')->setCity('Istanbul')->setCountry('Turkey');

        $body = $this->minimal(299.8)
            ->addBasketItem(BasketItem::create('Mug', 149.9, 2)->setId('mug-1')->setCategories('Home')->setItemType(BasketItem::TYPE_PHYSICAL))
            ->setInvoiceAddress($address)
            ->setDeliveryAddress($address)
            ->setReturnUrl('https://shop.example/return')
            ->setNotificationUrl('https://shop.example/notify')
            ->setClient('203.0.113.5', 'UA')
            ->setMerchantProcessId('p-1')
            ->setCustomParameter('Lang', 'En')
            ->setCustomParameter('MOTO', 'false')
            ->setField('groupCode', 'G1')
            ->toArray();

        self::assertSame([
            'name' => 'Mug',
            'quantity' => 2,
            'unitPrice' => 149.9,
            'category1' => 'Home',
            'itemIdGivenByMerchant' => 'mug-1',
            'itemType' => 'Physical',
        ], $body['basketItems'][0]);
        self::assertSame('Jane Doe', $body['invoiceAddress']['contactName']);
        self::assertSame('https://shop.example/return', $body['returnUrl']);
        self::assertSame('https://shop.example/notify', $body['notificationUrl']);
        self::assertSame('203.0.113.5', $body['clientIp']);
        self::assertSame('p-1', $body['merchantProcessId']);
        self::assertSame('Lang:En,MOTO:false', $body['customParameters']);
        self::assertSame('G1', $body['groupCode']);
    }

    /**
     * @dataProvider invalidRequests
     */
    public function testValidation(HostedPaymentRequest $request, string $expectedError): void
    {
        try {
            $request->toArray();
            self::fail('ValidationException expected.');
        } catch (ValidationException $e) {
            self::assertStringContainsString($expectedError, implode(' ', $e->getErrors()));
        }
    }

    /**
     * @return iterable<string, array{HostedPaymentRequest, string}>
     */
    public function invalidRequests(): iterable
    {
        $customer = Customer::create()->setId('c1');

        yield 'no customer' => [HostedPaymentRequest::create('ORD1', 10), 'Customer is required'];
        yield 'bad order id' => [HostedPaymentRequest::create('ORD 1/2', 10)->setCustomer($customer), 'Order id'];
        yield 'too long order id' => [HostedPaymentRequest::create(str_repeat('A', 33), 10)->setCustomer($customer), 'Order id'];
        yield 'zero amount' => [HostedPaymentRequest::create('ORD1', 0)->setCustomer($customer), 'Total amount'];
        yield 'three decimals' => [HostedPaymentRequest::create('ORD1', 10.005)->setCustomer($customer), 'Total amount'];
        yield 'unknown currency' => [HostedPaymentRequest::create('ORD1', 10, 'XYZ')->setCustomer($customer), 'Currency'];
        yield 'quoted phone' => [HostedPaymentRequest::create('ORD1', 10)->setCustomer(Customer::create()->setPhone("'5551112233'")), 'phone'];
        yield 'bad email' => [HostedPaymentRequest::create('ORD1', 10)->setCustomer(Customer::create()->setEmail('nope')), 'e-mail'];
        yield 'relative return url' => [HostedPaymentRequest::create('ORD1', 10)->setCustomer($customer)->setReturnUrl('/return'), 'returnUrl'];
        yield 'unknown instrument' => [HostedPaymentRequest::create('ORD1', 10)->setCustomer($customer)->addPaymentInstrument('Cash'), 'Unknown payment instrument'];
        yield 'basket mismatch' => [
            HostedPaymentRequest::create('ORD1', 100)->setCustomer($customer)->addBasketItem(BasketItem::create('A', 100, 2)),
            'Basket total (200.00) does not match the total amount (100.00)',
        ];
        yield 'bad basket quantity' => [
            HostedPaymentRequest::create('ORD1', 10)->setCustomer($customer)->addBasketItem(BasketItem::create('A', 10, 0)),
            'quantity',
        ];
    }

    public function testInternationalPhoneIsAccepted(): void
    {
        $request = HostedPaymentRequest::create('ORD1', 10)->setCustomer(Customer::create()->setPhone('+905551112233'));

        self::assertSame([], $request->validate());
    }
}
