<?php

declare(strict_types=1);

namespace Lidio\Tests\Unit;

use Lidio\Exception\InvalidSignatureException;
use Lidio\Exception\LidioException;
use Lidio\Notification\NotificationParser;
use PHPUnit\Framework\TestCase;

final class NotificationParserTest extends TestCase
{
    private const PASSWORD = 'api-password';

    private function body(): string
    {
        return (string) json_encode([
            'action' => 'Payment',
            'paymentResult' => 'Success',
            'processInfo' => ['orderId' => 'ORD1', 'totalAmountRequested' => 100],
            'paymentList' => [['orderId' => 'ORD1', 'systemTransId' => '777', 'currency' => 'TRY', 'fraudControlInfo' => ['isAutoCancelled' => false]]],
        ]);
    }

    public function testSignatureFormula(): void
    {
        // Base64(SHA256(body + password)), raw digest.
        self::assertSame(
            base64_encode(hash('sha256', 'abc' . 'pw', true)),
            NotificationParser::computeSignature('abc', 'pw')
        );
    }

    public function testParsesSignedJsonNotification(): void
    {
        $body = $this->body();
        $parser = new NotificationParser(self::PASSWORD);

        $notification = $parser->parse($body, NotificationParser::computeSignature($body, self::PASSWORD));

        self::assertTrue($notification->isVerified());
        self::assertSame('Payment', $notification->getAction());
        self::assertSame('ORD1', $notification->getOrderId());
        self::assertSame('777', $notification->getSystemTransId());
        self::assertSame('Success', $notification->getPaymentResult());
        self::assertTrue($notification->matchesOrder('ORD1', 100.0));
    }

    public function testParsesFormEncodedDataNotification(): void
    {
        $body = 'DATA=' . rawurlencode($this->body());
        $parser = new NotificationParser(self::PASSWORD);

        $notification = $parser->parse($body, NotificationParser::computeSignature($body, self::PASSWORD));

        self::assertSame('ORD1', $notification->getOrderId());
    }

    public function testRejectsWrongSignature(): void
    {
        $this->expectException(InvalidSignatureException::class);
        (new NotificationParser(self::PASSWORD))->parse($this->body(), 'not-the-hash');
    }

    public function testRejectsSignatureMadeWithAnotherPassword(): void
    {
        $body = $this->body();

        $this->expectException(InvalidSignatureException::class);
        (new NotificationParser(self::PASSWORD))->parse($body, NotificationParser::computeSignature($body, 'other'));
    }

    public function testRejectsTamperedBody(): void
    {
        $body = $this->body();
        $signature = NotificationParser::computeSignature($body, self::PASSWORD);

        $this->expectException(InvalidSignatureException::class);
        (new NotificationParser(self::PASSWORD))->parse(str_replace('100', '1', $body), $signature);
    }

    public function testRejectsMissingSignature(): void
    {
        $this->expectException(InvalidSignatureException::class);
        (new NotificationParser(self::PASSWORD))->parse($this->body(), null);
    }

    public function testRejectsUnreadableBody(): void
    {
        $body = '<xml/>';

        $this->expectException(LidioException::class);
        (new NotificationParser(self::PASSWORD))->parse($body, NotificationParser::computeSignature($body, self::PASSWORD));
    }

    public function testParseUnverifiedIsMarkedUnverified(): void
    {
        self::assertFalse(NotificationParser::parseUnverified($this->body())->isVerified());
    }

    public function testReadsSignatureHeader(): void
    {
        self::assertSame('h1', NotificationParser::signatureFromServer(['HTTP_PARAMETERSHASH' => 'h1']));
        self::assertNull(NotificationParser::signatureFromServer([]));
        self::assertSame('h2', NotificationParser::signatureFromHeaders(['parametershash' => 'h2']));
        self::assertSame('h3', NotificationParser::signatureFromHeaders(['ParametersHash' => ['h3']]));
        self::assertNull(NotificationParser::signatureFromHeaders(['Other' => 'x']));
    }

    public function testRequiresPassword(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new NotificationParser('');
    }
}
