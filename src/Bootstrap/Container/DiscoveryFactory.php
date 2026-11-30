<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Bootstrap\Container;

use Acme\Expenses\Configuration\Settings;
use Clavia\Sdk\Discovery;
use Clavia\Sdk\Environment;
use Clavia\Sdk\Issuer;
use GuzzleHttp\Psr7\HttpFactory;
use Psr\Container\ContainerInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

final class DiscoveryFactory
{
    public function __invoke(ContainerInterface $container): Discovery
    {
        $settings = Services::get($container, Settings::class);
        $psr17 = Services::get($container, HttpFactory::class);

        return new Discovery(
            Issuer::fromUrl(
                $settings->issuer,
                $settings->isDevelopment ? Environment::Development : Environment::Production,
            ),
            Services::get($container, ClientInterface::class),
            $psr17,
            $psr17,
            cache: Services::get($container, CacheInterface::class),
            logger: Services::get($container, LoggerInterface::class),
        );
    }
}
