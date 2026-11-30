<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Bootstrap\Container;

use Acme\Expenses\Configuration\ProvisioningSettings;
use Clavia\Sdk\Discovery;
use Clavia\Sdk\Environment;
use Clavia\Sdk\Issuer;
use Clavia\Sdk\Management\ClientCredentials;
use Clavia\Sdk\Management\ManagementClient;
use GuzzleHttp\Psr7\HttpFactory;
use Psr\Container\ContainerInterface;

/** The Management API client, acting as the operator's machine client (client credentials). */
final class ManagementClientFactory
{
    public function __invoke(ContainerInterface $container): ManagementClient
    {
        $settings = Services::get($container, ProvisioningSettings::class);
        $psr17 = Services::get($container, HttpFactory::class);
        $discovery = new Discovery(
            Issuer::fromUrl(
                $settings->issuer,
                $settings->isDevelopment ? Environment::Development : Environment::Production,
            ),
            GuzzleClients::make($settings->caBundle),
            $psr17,
            $psr17,
        );

        return new ManagementClient(
            $settings->managementUrl,
            new ClientCredentials(
                $discovery,
                $settings->managementAudience,
                $settings->managementClientId,
                $settings->managementClientSecret,
            ),
        );
    }
}
