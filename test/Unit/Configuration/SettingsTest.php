<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Test\Unit\Configuration;

use Acme\Expenses\Configuration\InvalidSettings;
use Acme\Expenses\Configuration\Settings;
use PHPUnit\Framework\TestCase;

final class SettingsTest extends TestCase
{
    /** @return array<string, string> */
    private static function environment(): array
    {
        return [
            'CLAVIA_ISSUER' => 'https://auth.clavia.test',
            'CLAVIA_API_AUDIENCE' => 'https://api.acme.test',
            'CLAVIA_API_URL' => 'https://api.acme.test',
        ];
    }

    public function testTheDefaultsAreProductionOnRedis(): void
    {
        $settings = Settings::fromEnvironment(self::environment());

        self::assertFalse($settings->isDevelopment);
        self::assertSame('redis', $settings->redisHost);
        self::assertSame(6379, $settings->redisPort);
        self::assertNull($settings->apiClientId);
        self::assertNull($settings->caBundle);
    }

    public function testAMissingVariableIsNamed(): void
    {
        $environment = self::environment();
        unset($environment['CLAVIA_ISSUER']);

        try {
            Settings::fromEnvironment($environment);
            self::fail('A missing variable must be refused.');
        } catch (InvalidSettings $refused) {
            self::assertStringContainsString('CLAVIA_ISSUER is not set', $refused->getMessage());
        }
    }

    public function testPlainHttpIsRefusedInProductionAndAllowedInDevelopment(): void
    {
        $environment = ['CLAVIA_ISSUER' => 'http://auth.clavia.test'] + self::environment();

        try {
            Settings::fromEnvironment($environment);
            self::fail('Plain http must be refused in production.');
        } catch (InvalidSettings $refused) {
            self::assertStringContainsString('CLAVIA_ISSUER', $refused->getMessage());
        }

        $development = Settings::fromEnvironment($environment + ['ACME_ENVIRONMENT' => 'development']);
        self::assertTrue($development->isDevelopment);
    }

    public function testTheClientIdAndItsSecretGoTogether(): void
    {
        $this->expectException(InvalidSettings::class);

        Settings::fromEnvironment(self::environment() + ['CLAVIA_API_CLIENT_ID' => 'acme-api']);
    }

    public function testASecretNeverShowsInAnErrorMessage(): void
    {
        try {
            Settings::fromEnvironment(['CLAVIA_ISSUER' => 'ftp://s3cret.example'] + self::environment());
            self::fail('A non-http issuer must be refused.');
        } catch (InvalidSettings $refused) {
            self::assertStringNotContainsString('s3cret', $refused->getMessage());
        }
    }

    public function testThePortIsABoundedNumber(): void
    {
        $this->expectException(InvalidSettings::class);

        Settings::fromEnvironment(self::environment() + ['REDIS_PORT' => '99999']);
    }
}
