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
use RuntimeException;

use function get_debug_type;
use function sprintf;

/**
 * The composition root's one way to ask the container for a service, so every factory is typed for Psalm level 1:
 * what comes back is checked to be what was asked for, never trusted as `mixed`.
 */
final class Services
{
    /**
     * @template T of object
     * @param class-string<T> $id
     * @return T
     */
    public static function get(ContainerInterface $container, string $id): object
    {
        $service = $container->get($id);
        if (!$service instanceof $id) {
            throw new RuntimeException(
                sprintf('Service %s is a %s, not what it is registered for.', $id, get_debug_type($service)),
            );
        }

        return $service;
    }
}
