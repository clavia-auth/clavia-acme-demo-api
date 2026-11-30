<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Bootstrap\Container;

use Acme\Expenses\Adapter\Primary\Http\Shared\Responder;
use GuzzleHttp\Psr7\HttpFactory;
use Psr\Container\ContainerInterface;

final class ResponderFactory
{
    public function __invoke(ContainerInterface $container): Responder
    {
        $psr17 = Services::get($container, HttpFactory::class);

        return new Responder($psr17, $psr17);
    }
}
