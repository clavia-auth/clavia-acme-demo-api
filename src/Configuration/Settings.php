<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Configuration;

use SensitiveParameter;

use function filter_var;
use function parse_url;
use function str_starts_with;

use const FILTER_VALIDATE_INT;
use const FILTER_VALIDATE_URL;
use const PHP_URL_FRAGMENT;
use const PHP_URL_QUERY;

/**
 * What the API reads from its environment. Plain data with no dependency: the domain and the application never see
 * it, they are handed the values they need.
 */
final readonly class Settings
{
    public function __construct(
        /** Clavia's issuer, the authorization server's origin (`https://auth.clavia.test` in development). */
        public string $issuer,
        /** The API's identifier at Clavia: a token for another API is refused. */
        public string $apiAudience,
        /** Where callers reach this API: what a DPoP proof must name, whatever the `Host` header says. */
        public string $apiUrl,
        /** Development relaxes nothing the SDK holds firm, but allows plain http on this machine. */
        public bool $isDevelopment,
        /** The API's own client, to introspect opaque tokens (Clavia's default); null checks JWTs only. */
        public ?string $apiClientId,
        public ?string $apiClientSecret,
        /**
         * The Authorization API at Clavia (`https://management.{domain}/access`): its URL is its audience. Null
         * where nothing asks it anything, which is every deployment deciding from the scopes alone.
         */
        public ?string $accessUrl,
        /**
         * The Management API (`https://management.{domain}/api/v1`) and its identifier, where the API's own client
         * reads who a person is (`read:users`) to show their name. Null shows everybody by id.
         */
        public ?string $managementUrl,
        public ?string $managementAudience,
        /** `scopes` (the token alone decides) or `relationships` (Clavia and OpenFGA decide). */
        public Authorization $authorization,
        public string $redisHost,
        public int $redisPort,
        /** A PEM file of the certificate authority to trust for Clavia's names (mkcert's root in development). */
        public ?string $caBundle,
    ) {
    }

    /** @param array<string, string> $env */
    public static function fromEnvironment(array $env): self
    {
        $read = static fn (string $name): ?string => ($env[$name] ?? '') !== '' ? $env[$name] : null;
        $require = static fn (string $name): string => $read($name) ?? throw InvalidSettings::missing($name);

        $development = ($read('ACME_ENVIRONMENT') ?? 'production') === 'development';
        $clientId = $read('CLAVIA_API_CLIENT_ID');
        $clientSecret = $read('CLAVIA_API_CLIENT_SECRET');
        if (($clientId === null) !== ($clientSecret === null)) {
            throw InvalidSettings::because('CLAVIA_API_CLIENT_ID and CLAVIA_API_CLIENT_SECRET', 'go together');
        }

        $management = ($url = $read('CLAVIA_MANAGEMENT_URL')) === null
            ? null
            : self::url('CLAVIA_MANAGEMENT_URL', $url, $development);

        return new self(
            issuer: self::url('CLAVIA_ISSUER', $require('CLAVIA_ISSUER'), $development),
            apiAudience: self::url('CLAVIA_API_AUDIENCE', $require('CLAVIA_API_AUDIENCE'), $development),
            apiUrl: self::url('CLAVIA_API_URL', $require('CLAVIA_API_URL'), $development),
            isDevelopment: $development,
            apiClientId: $clientId,
            apiClientSecret: $clientSecret,
            accessUrl: ($access = $read('CLAVIA_ACCESS_URL')) === null
                ? null
                : self::url('CLAVIA_ACCESS_URL', $access, $development),
            managementUrl: $management,
            managementAudience: $management === null ? null : self::url(
                'CLAVIA_MANAGEMENT_AUDIENCE',
                $read('CLAVIA_MANAGEMENT_AUDIENCE') ?? $management . '/',
                $development,
            ),
            authorization: Authorization::of($read('ACME_AUTHORIZATION')),
            redisHost: $read('REDIS_HOST') ?? 'redis',
            redisPort: self::port('REDIS_PORT', $read('REDIS_PORT') ?? '6379'),
            caBundle: $read('CLAVIA_CA_BUNDLE'),
        );
    }

    /** An absolute https URL (http too in development) with no query and no fragment. */
    public static function url(string $name, #[SensitiveParameter] string $value, bool $development): string
    {
        $scheme = $development ? ['https://', 'http://'] : ['https://'];
        $schemeOk = false;
        foreach ($scheme as $prefix) {
            $schemeOk = $schemeOk || str_starts_with($value, $prefix);
        }
        if (
            !$schemeOk
            || filter_var($value, FILTER_VALIDATE_URL) === false
            || parse_url($value, PHP_URL_QUERY) !== null
            || parse_url($value, PHP_URL_FRAGMENT) !== null
        ) {
            throw InvalidSettings::because(
                $name,
                $development ? 'is not an absolute http(s) URL' : 'is not an https URL',
            );
        }

        return $value;
    }

    private static function port(string $name, string $value): int
    {
        $port = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);

        return $port === false ? throw InvalidSettings::because($name, 'is not a port') : $port;
    }
}
