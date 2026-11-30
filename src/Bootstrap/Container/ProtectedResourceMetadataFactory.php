<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Bootstrap\Container;

use Acme\Expenses\Application\Provisioning\AcmeBlueprint;
use Clavia\Sdk\Api\ProtectedResourceMetadata;
use Clavia\Sdk\Api\Verifier;
use GuzzleHttp\Psr7\HttpFactory;
use Psr\Container\ContainerInterface;

final class ProtectedResourceMetadataFactory
{
    public function __invoke(ContainerInterface $container): ProtectedResourceMetadata
    {
        $psr17 = Services::get($container, HttpFactory::class);

        return new ProtectedResourceMetadata(
            Services::get($container, Verifier::class),
            AcmeBlueprint::permissionValues(),
            $psr17,
            $psr17,
        );
    }
}
