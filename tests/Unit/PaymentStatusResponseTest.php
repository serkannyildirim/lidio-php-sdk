<?php

declare(strict_types=1);

namespace Lidio\Tests\Unit;

use Lidio\HostedPayment\PaymentStatusResponse;
use PHPUnit\Framework\TestCase;

final class PaymentStatusResponseTest extends TestCase
{
    /**
     * Shape of a real successful GetHostedPaymentStatus response (values shortened).
     *
     * @param array<string, mixed> $payment
     *
     * @return array<string, mixed>
     */
    private function response(string $paymentResult = 'Success', array $payment = []): array
    {
        return [
            'result' => 'Success',
            'resultDetail' => 'Success',
            'resultMessage' => '',
            'paymentResult' => $paymentResult,
            'processInfo' => [
                'orderId' => 'ORD1',
                'totalAmountRequested' => 299.8,
                'totalAmountProcessed' => 306.23,
            ],
            'paymentList' => [array_replace_recursive([
                'orderId' => 'ORD1',
                'isSuccess' => $paymentResult === 'Success',
                'systemTransId' => '201045371',
                'amountRequested' => 299.8,
                'amountProcessed' => 306.23,
                'installmentCount' => 2,
                'currency' => 'TRY',
                'instrumentDetail' => ['card' => ['maskedCardNumber' => '540667******5403', 'cardBankName' => 'İşbank']],
                'acquirerResultDetail' => ['pos' => ['message' => ' Approved ']],
                'resultCategory' => [
                    'categoryCode' => 'LD00',
                    'recommendedUIMessageTR' => 'Ödemeniz Başarıyla Gerçekleşti',
                    'recommendedUIMessageEN' => 'Your payment was successful',
                ],
                'fraudControlInfo' => ['fraudControlResult' => null, 'isAutoCancelled' => false],
            ], $payment)],
        ];
    }

    public function testSuccessfulPayment(): void
    {
        $status = new PaymentStatusResponse($this->response());

        self::assertTrue($status->isQuerySuccessful());
        self::assertTrue($status->isPaid());
        self::assertFalse($status->isPending());
        self::assertFalse($status->isFailed());
        self::assertSame('ORD1', $status->getOrderId());
        self::assertSame('201045371', $status->getSystemTransId());
        self::assertSame(306.23, $status->getTotalAmountProcessed());
        self::assertSame('Ödemeniz Başarıyla Gerçekleşti', $status->getMessage());
        self::assertSame('Your payment was successful', $status->getMessage('en'));

        $payment = $status->getPayment();
        self::assertNotNull($payment);
        self::assertSame(2, $payment->getInstallmentCount());
        self::assertSame('540667******5403', $payment->getMaskedCardNumber());
        self::assertSame('Approved', $payment->getBankMessage());
    }

    public function testMatchesOrderComparesRequestedAmountNotProcessed(): void
    {
        $status = new PaymentStatusResponse($this->response());

        self::assertTrue($status->matchesOrder('ORD1', 299.80, 'TRY'));
        self::assertTrue($status->matchesOrder('ORD1', 299.8, 'try'));
        self::assertFalse($status->matchesOrder('ORD1', 306.23, 'TRY'), 'Processed amount includes interest.');
        self::assertFalse($status->matchesOrder('ORD1', 50, 'TRY'), 'Tampered amount.');
        self::assertFalse($status->matchesOrder('ORD2', 299.8, 'TRY'), 'Other order.');
        self::assertFalse($status->matchesOrder('ORD1', 299.8, 'USD'), 'Other currency.');
    }

    public function testRefusedPayment(): void
    {
        $status = new PaymentStatusResponse($this->response('Refused', [
            'resultCategory' => ['recommendedUIMessageTR' => 'Banka ödemenize onay vermedi'],
        ]));

        self::assertFalse($status->isPaid());
        self::assertTrue($status->isFailed());
        self::assertSame('Banka ödemenize onay vermedi', $status->getMessage());
    }

    /**
     * @dataProvider pendingResults
     */
    public function testPendingResults(string $paymentResult): void
    {
        $status = new PaymentStatusResponse($this->response($paymentResult));

        self::assertTrue($status->isPending());
        self::assertFalse($status->isPaid());
        self::assertFalse($status->isFailed());
    }

    /**
     * @return iterable<array{string}>
     */
    public function pendingResults(): iterable
    {
        yield ['NewProcess'];
        yield ['WaitingForApproval'];
        yield ['Pending'];
        yield ['UnexpectedState'];
    }

    public function testFraudCheckInProcessIsNotPaidYet(): void
    {
        $status = new PaymentStatusResponse($this->response('Success', ['fraudControlInfo' => ['fraudControlResult' => 'InProcess']]));

        self::assertFalse($status->isPaid());
        self::assertTrue($status->isFraudCheckPending());
        self::assertTrue($status->isPending());
    }

    public function testFraudRiskDetectedIsFailed(): void
    {
        $status = new PaymentStatusResponse($this->response('Success', ['fraudControlInfo' => ['fraudControlResult' => 'RiskDetected']]));

        self::assertFalse($status->isPaid());
        self::assertTrue($status->isFailed());
    }

    public function testFraudAutoCancelIsFailed(): void
    {
        $status = new PaymentStatusResponse($this->response('Success', ['fraudControlInfo' => ['isAutoCancelled' => true]]));

        self::assertFalse($status->isPaid());
        self::assertTrue($status->isFailed());
        self::assertTrue($status->isAutoCancelledByFraudControl());
    }

    public function testRiskNotDetectedIsPaid(): void
    {
        $status = new PaymentStatusResponse($this->response('Success', ['fraudControlInfo' => ['fraudControlResult' => 'RiskNotDetected']]));

        self::assertTrue($status->isPaid());
    }

    public function testNotFound(): void
    {
        $status = new PaymentStatusResponse(['result' => 'TransactionNotFound', 'resultMessage' => 'Not found']);

        self::assertTrue($status->isNotFound());
        self::assertFalse($status->isPaid());
        self::assertFalse($status->isPending());
        self::assertFalse($status->isFailed());
        self::assertNull($status->getPayment());
        self::assertSame('Not found', $status->getMessage());
    }
}
