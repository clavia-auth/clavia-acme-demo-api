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
use Acme\Expenses\Application\Port\ClaviaConfiguration;
use Acme\Expenses\Application\Provisioning\Provision;
use Acme\Expenses\Configuration\Settings;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

/**
 * Provisioning, with the Authorization API when the API's own client is already configured.
 *
 * On the very first run it is not: the clients are made by that run, and the next one writes the relationships
 * with them. `make provision` therefore provisions, grants, restarts and provisions again.
 */
final class ProvisionFactory
{
    /**
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): Provision
    {
        $settings = Services::get($container, Settings::class);
        $speaks = $settings->apiClientId !== null && $settings->apiClientSecret !== null;

        return new Provision(
            Services::get($container, ClaviaConfiguration::class),
            $speaks ? Services::get($container, AccessApi::class) : null,
        );
    }
}
