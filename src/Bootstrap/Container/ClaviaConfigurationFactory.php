<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Bootstrap\Container;

use Acme\Expenses\Adapter\Secondary\Clavia\ManagementClaviaConfiguration;
use Acme\Expenses\Application\Port\ClaviaConfiguration;
use Clavia\Sdk\Management\ManagementClient;
use Psr\Container\ContainerInterface;

final class ClaviaConfigurationFactory
{
    public function __invoke(ContainerInterface $container): ClaviaConfiguration
    {
        return new ManagementClaviaConfiguration(Services::get($container, ManagementClient::class));
    }
}
