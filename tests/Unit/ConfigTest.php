<?php

declare(strict_types=1);

namespace Lidio\Tests\Unit;

use Lidio\Config;
use Lidio\Environment;
use PHPUnit\Framework\TestCase;

final class ConfigTest extends TestCase
{
    public function testTestEnvironmentUsesDocumentedBaseUrl(): void
    {
        $config = Config::test('MERCHANT', 'key');

        self::assertSame('https://test.lidio.com/api', $config->getBaseUrl());
        self::assertFalse($config->isProduction());
    }

    public function testProductionEnvironmentUsesDocumentedBaseUrl(): void
    {
        $config = Config::production('MERCHANT', 'key');

        self::assertSame('https://api.lidio.com', $config->getBaseUrl());
        self::assertTrue($config->isProduction());
    }

    public function testBaseUrlCanBeOverridden(): void
    {
        $config = Config::production('MERCHANT', 'key', null, ['base_url' => 'https://example.test/api/']);

        self::assertSame('https://example.test/api', $config->getBaseUrl());
    }

    public function testAuthorizationHeaderAddsPrefixOnce(): void
    {
        self::assertSame('MxS2S abc', Config::test('M', 'abc')->getAuthorizationHeader());
        self::assertSame('MxS2S abc', Config::test('M', 'MxS2S abc')->getAuthorizationHeader());
    }

    public function testEmptyApiPasswordIsTreatedAsMissing(): void
    {
        self::assertNull(Config::test('M', 'k', '')->getApiPassword());
        self::assertSame('secret', Config::test('M', 'k', 'secret')->getApiPassword());
    }

    public function testRejectsEmptyCredentials(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Config('M', '   ');
    }

    public function testRejectsUnknownEnvironment(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Config('M', 'k', 'staging');
    }

    public function testEnvironmentConstants(): void
    {
        self::assertSame('test', Environment::TEST);
        self::assertSame('production', Environment::PRODUCTION);
    }
}
