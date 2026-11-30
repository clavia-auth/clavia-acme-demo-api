<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Bootstrap\Container;

use Clavia\Sdk\Redis\RedisReplayCache;
use Clavia\Sdk\ReplayCache;
use Psr\Container\ContainerInterface;
use Redis;

/** Each DPoP proof is accepted once, by every process of the API. */
final class ReplayCacheFactory
{
    public function __invoke(ContainerInterface $container): ReplayCache
    {
        return new RedisReplayCache(Services::get($container, Redis::class), 'acme-api:dpop:');
    }
}
