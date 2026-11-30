<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Bootstrap\Container;

use Acme\Expenses\Bootstrap\ConfigProvider;
use Psr\Container\ContainerInterface;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\CommandLoader\ContainerCommandLoader;

/** Commands are built when one is run, so `bin/acme list` needs none of their settings. */
final class ConsoleFactory
{
    public function __invoke(ContainerInterface $container): Application
    {
        $application = new Application('Acme Expenses');
        $application->setCommandLoader(new ContainerCommandLoader($container, ConfigProvider::CONSOLE_COMMANDS));

        return $application;
    }
}
