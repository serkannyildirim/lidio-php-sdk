<?php

declare(strict_types=1);

namespace Lidio\Tests\Unit;

use Lidio\Config;
use Lidio\Exception\ApiException;
use Lidio\Exception\ValidationException;
use Lidio\HostedPayment\Customer;
use Lidio\HostedPayment\HostedPaymentRequest;
use Lidio\LidioClient;
use Lidio\Tests\Fixtures\FakeHttpClient;
use PHPUnit\Framework\TestCase;

final class LidioClientTest extends TestCase
{
    private FakeHttpClient $http;
    private LidioClient $client;

    protected function setUp(): void
    {
        $this->http = new FakeHttpClient();
        $this->client = new LidioClient(Config::test('MERCHANT', 'secret-key', 'api-password'), $this->http);
    }

    public function testStartHostedPaymentSendsHeadersAndParsesResponse(): void
    {
        $this->http->queue([
            'result' => 'Success',
            'resultMessage' => '',
            'orderId' => 'ORD1',
            'systemTransId' => '123',
            'redirectURL' => 'https://test.lidio.com/VPayment/VPayStep1?Token=abc',
        ]);

        $response = $this->client->startHostedPayment(
            HostedPaymentRequest::create('ORD1', 10)->setCustomer(Customer::create()->setId('c1'))
        );

        $request = $this->http->requests[0];
        self::assertSame('https://test.lidio.com/api/StartHostedPaymentProcess', $request['url']);
        self::assertSame('MERCHANT', $request['headers']['MerchantCode']);
        self::assertSame('MxS2S secret-key', $request['headers']['Authorization']);
        self::assertSame('application/json', $request['headers']['Content-Type']);
        self::assertSame('ORD1', $this->http->lastJson()['orderId']);

        self::assertTrue($response->isSuccess());
        self::assertSame('https://test.lidio.com/VPayment/VPayStep1?Token=abc', $response->getRedirectUrl());
        self::assertSame('123', $response->getSystemTransId());
    }

    public function testBusinessErrorsAreReturnedNotThrown(): void
    {
        $this->http->queue(['result' => 'InvalidCredential', 'resultMessage' => 'Invalid credentials'], 401);

        $response = $this->client->startHostedPayment(
            HostedPaymentRequest::create('ORD1', 10)->setCustomer(Customer::create()->setId('c1'))
        );

        self::assertFalse($response->isSuccess());
        self::assertSame('InvalidCredential', $response->getResult());
        self::assertNull($response->getRedirectUrl());
    }

    public function testInvalidRequestIsNotSent(): void
    {
        $this->expectException(ValidationException::class);

        try {
            $this->client->startHostedPayment(HostedPaymentRequest::create('ORD1', 10));
        } finally {
            self::assertSame([], $this->http->requests);
        }
    }

    public function testNonJsonResponseThrowsApiException(): void
    {
        $this->http->queue('<html>Bad gateway</html>', 502);

        try {
            $this->client->getHostedPaymentStatus('ORD1');
            self::fail('ApiException expected.');
        } catch (ApiException $e) {
            self::assertSame(502, $e->getHttpStatus());
            self::assertStringContainsString('Bad gateway', $e->getResponseBody());
        }
    }

    public function testErrorStatusWithoutResultThrowsApiException(): void
    {
        $this->http->queue(['message' => 'Internal error'], 500);

        $this->expectException(ApiException::class);
        $this->client->getHostedPaymentStatus('ORD1');
    }

    public function testGetHostedPaymentStatusRequest(): void
    {
        $this->http->queue(['result' => 'Success', 'paymentResult' => 'NewProcess']);

        $status = $this->client->getHostedPaymentStatus('ORD1', '555', ['clientIp' => '203.0.113.5']);

        self::assertSame('https://test.lidio.com/api/GetHostedPaymentStatus', $this->http->requests[0]['url']);
        self::assertSame(['orderId' => 'ORD1', 'systemTransId' => '555', 'clientIp' => '203.0.113.5'], $this->http->lastJson());
        self::assertTrue($status->isPending());
    }

    public function testSystemTransIdIsOptional(): void
    {
        $this->http->queue(['result' => 'Success']);

        $this->client->getHostedPaymentStatus('ORD1');

        self::assertSame(['orderId' => 'ORD1'], $this->http->lastJson());
    }

    public function testNotificationsNeedApiPassword(): void
    {
        $client = new LidioClient(Config::test('M', 'k'), $this->http);

        $this->expectException(\LogicException::class);
        $client->notifications();
    }

    public function testCallRejectsUnsafeMethodNames(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->client->call('../StartHostedPaymentProcess', []);
    }
}
