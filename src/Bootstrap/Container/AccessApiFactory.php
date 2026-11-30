<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Bootstrap\Container;

use Acme\Expenses\Adapter\Secondary\Authorization\AccessApi;
use Acme\Expenses\Configuration\InvalidSettings;
use Acme\Expenses\Configuration\Settings;
use Clavia\Sdk\Discovery;
use Clavia\Sdk\Environment;
use Clavia\Sdk\Issuer;
use Clavia\Sdk\Management\ClientCredentials;
use GuzzleHttp\Psr7\HttpFactory;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * The Authorization API, as the API's own client. The audience is the Authorization API's URL, with no trailing
 * slash, and the SDK keeps the token until it expires.
 */
final class AccessApiFactory
{
    public function __invoke(ContainerInterface $container): AccessApi
    {
        $settings = Services::get($container, Settings::class);
        if ($settings->apiClientId === null || $settings->apiClientSecret === null) {
            throw InvalidSettings::because(
                'CLAVIA_API_CLIENT_ID and CLAVIA_API_CLIENT_SECRET',
                'are what the API speaks for itself with, and relationships need them',
            );
        }
        $access = $settings->accessUrl ?? throw InvalidSettings::missing('CLAVIA_ACCESS_URL');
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

        return new AccessApi(
            new ClientCredentials(
                $discovery,
                $access,
                $settings->apiClientId,
                $settings->apiClientSecret,
            ),
            GuzzleClients::make($settings->caBundle),
            $psr17,
            $psr17,
            $access,
            Services::get($container, LoggerInterface::class),
        );
    }
}
