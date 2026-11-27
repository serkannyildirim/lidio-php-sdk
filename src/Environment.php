<?php

declare(strict_types=1);

namespace Lidio;

/**
 * Lidio API environments and their base URLs.
 *
 * Base URLs are taken from the Lidio API documentation ("Introduction" page).
 * If Lidio gives you a different URL, pass it with the "base_url" option of {@see Config}.
 */
final class Environment
{
    public const TEST = 'test';
    public const PRODUCTION = 'production';

    private const BASE_URLS = [
        self::TEST => 'https://test.lidio.com/api',
        self::PRODUCTION => 'https://api.lidio.com',
    ];

    private function __construct()
    {
    }

    public static function baseUrl(string $environment): string
    {
        if (!isset(self::BASE_URLS[$environment])) {
            throw new \InvalidArgumentException(sprintf(
                'Unknown Lidio environment "%s". Use Environment::TEST or Environment::PRODUCTION.',
                $environment
            ));
        }

        return self::BASE_URLS[$environment];
    }
}
