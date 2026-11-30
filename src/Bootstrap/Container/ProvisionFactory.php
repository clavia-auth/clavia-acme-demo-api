<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Bootstrap\Container;

use Acme\Expenses\Application\Port\ClaviaConfiguration;
use Acme\Expenses\Application\Provisioning\Provision;
use Psr\Container\ContainerInterface;

final class ProvisionFactory
{
    public function __invoke(ContainerInterface $container): Provision
    {
        return new Provision(Services::get($container, ClaviaConfiguration::class));
    }
}
