<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Configuration;

/**
 * What `bin/acme provision` reads: the Management API to configure, and the hosts the demo's clients live at.
 * The operator's credentials never leave this object.
 */
final readonly class ProvisioningSettings
{
    public function __construct(
        public string $issuer,
        /** The Management API's base URL, `https://management.clavia.test/api/v1`. */
        public string $managementUrl,
        /** The Management API's identifier at Clavia, the audience of the operator's token. */
        public string $managementAudience,
        public string $managementClientId,
        public string $managementClientSecret,
        public string $apiAudience,
        /** The Next.js application's origin: its redirect URIs derive from it. */
        public string $appUrl,
        public bool $isDevelopment,
        public ?string $caBundle,
        /** The directory the secrets of the clients just made are written to, never printed. */
        public string $credentialsDirectory,
        /** The authorization model, in OpenFGA's JSON form, as `resources/authorization/acme.fga` reads. */
        public string $authorizationModel,
    ) {
    }

    /** @param array<string, string> $env */
    public static function fromEnvironment(array $env): self
    {
        $read = static fn (string $name): ?string => ($env[$name] ?? '') !== '' ? $env[$name] : null;
        $require = static fn (string $name): string => $read($name) ?? throw InvalidSettings::missing($name);
        $development = ($read('ACME_ENVIRONMENT') ?? 'production') === 'development';
        $managementUrl = Settings::url('CLAVIA_MANAGEMENT_URL', $require('CLAVIA_MANAGEMENT_URL'), $development);

        return new self(
            issuer: Settings::url('CLAVIA_ISSUER', $require('CLAVIA_ISSUER'), $development),
            managementUrl: $managementUrl,
            managementAudience: Settings::url(
                'CLAVIA_MANAGEMENT_AUDIENCE',
                $read('CLAVIA_MANAGEMENT_AUDIENCE') ?? $managementUrl . '/',
                $development,
            ),
            managementClientId: $require('CLAVIA_MANAGEMENT_CLIENT_ID'),
            managementClientSecret: $require('CLAVIA_MANAGEMENT_CLIENT_SECRET'),
            apiAudience: Settings::url('CLAVIA_API_AUDIENCE', $require('CLAVIA_API_AUDIENCE'), $development),
            appUrl: Settings::url('ACME_APP_URL', $require('ACME_APP_URL'), $development),
            isDevelopment: $development,
            caBundle: $read('CLAVIA_CA_BUNDLE'),
            credentialsDirectory: $read('ACME_CREDENTIALS_DIR') ?? 'var',
            authorizationModel: $read('ACME_AUTHORIZATION_MODEL') ?? 'resources/authorization/acme.json',
        );
    }
}
