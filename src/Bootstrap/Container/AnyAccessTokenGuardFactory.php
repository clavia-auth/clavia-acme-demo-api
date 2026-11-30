<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Bootstrap\Container;

use Clavia\Sdk\Api\RequireAccessToken;
use Clavia\Sdk\Api\Requirements;
use Clavia\Sdk\Api\Verifier;
use GuzzleHttp\Psr7\HttpFactory;
use Psr\Container\ContainerInterface;

/** A valid access token for this API; what it may do is decided further in, by scope and by relationship. */
final class AnyAccessTokenGuardFactory
{
    public function __invoke(ContainerInterface $container): RequireAccessToken
    {
        $psr17 = Services::get($container, HttpFactory::class);

        return new RequireAccessToken(Services::get($container, Verifier::class), Requirements::none(), $psr17, $psr17);
    }
}
