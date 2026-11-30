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
use Psr\Container\ContainerInterface;
use Psr\Http\Client\ClientInterface;

final class HttpClientFactory
{
    public function __invoke(ContainerInterface $container): ClientInterface
    {
        return GuzzleClients::make(Services::get($container, Settings::class)->caBundle);
    }
}
