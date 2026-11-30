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
use Clavia\Sdk\Api\Introspection;
use Clavia\Sdk\Api\Verifier;
use Clavia\Sdk\Discovery;
use Clavia\Sdk\ReplayCache;
use Psr\Container\ContainerInterface;

/** Opaque tokens (Clavia's default) are checked at the introspection endpoint, as the API's own client. */
final class VerifierFactory
{
    public function __invoke(ContainerInterface $container): Verifier
    {
        $settings = Services::get($container, Settings::class);

        return new Verifier(
            Services::get($container, Discovery::class),
            audience: $settings->apiAudience,
            url: $settings->apiUrl,
            replayCache: Services::get($container, ReplayCache::class),
            introspection: $settings->apiClientId === null || $settings->apiClientSecret === null
                ? null
                : Introspection::asClient($settings->apiClientId, $settings->apiClientSecret),
        );
    }
}
