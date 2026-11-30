<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Bootstrap\Container;

use Psr\Container\ContainerInterface;
use Psr\SimpleCache\CacheInterface;
use Redis;
use Symfony\Component\Cache\Adapter\RedisAdapter;
use Symfony\Component\Cache\Psr16Cache;

/** The PSR-16 cache every process shares: the issuer's discovery document and keys are fetched once, not per request. */
final class CacheFactory
{
    public function __invoke(ContainerInterface $container): CacheInterface
    {
        return new Psr16Cache(new RedisAdapter(Services::get($container, Redis::class), 'acme-api'));
    }
}
