<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Bootstrap\Container;

use Acme\Expenses\Adapter\Primary\Cli\ProvisionCommand;
use Acme\Expenses\Application\Provisioning\Provision;
use Acme\Expenses\Configuration\ProvisioningSettings;
use Psr\Container\ContainerInterface;

final class ProvisionCommandFactory
{
    public function __invoke(ContainerInterface $container): ProvisionCommand
    {
        return new ProvisionCommand(
            Services::get($container, Provision::class),
            Services::get($container, ProvisioningSettings::class),
        );
    }
}
