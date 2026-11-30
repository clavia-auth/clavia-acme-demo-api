<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Bootstrap\Container;

use Acme\Expenses\Adapter\Secondary\Clavia\ManagementPeople;
use Acme\Expenses\Adapter\Secondary\Clavia\NamelessPeople;
use Acme\Expenses\Application\Port\People;
use Acme\Expenses\Configuration\Settings;
use Clavia\Sdk\Discovery;
use Clavia\Sdk\Management\ClientCredentials;
use Clavia\Sdk\Management\ManagementClient;
use Psr\Container\ContainerInterface;
use Psr\Container\ContainerExceptionInterface;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

/**
 * The names beside the ids, read from the Management API as the API's own client, which `bin/grant-client` gives
 * `read:users` and nothing else there. Not the operator's machine client of `acme:provision`: the API serving
 * requests never holds the authority to change Clavia. Without its own client, or the Management API's URL, the API
 * shows everybody by id.
 */
final class PeopleFactory
{
    /**
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): People
    {
        $settings = Services::get($container, Settings::class);
        if (
            $settings->apiClientId === null
            || $settings->apiClientSecret === null
            || $settings->managementUrl === null
            || $settings->managementAudience === null
        ) {
            return new NamelessPeople();
        }

        return new ManagementPeople(
            new ManagementClient(
                $settings->managementUrl,
                new ClientCredentials(
                    Services::get($container, Discovery::class),
                    $settings->managementAudience,
                    $settings->apiClientId,
                    $settings->apiClientSecret,
                    scopes: ['read:users'],
                ),
            ),
            Services::get($container, CacheInterface::class),
            Services::get($container, LoggerInterface::class),
        );
    }
}
