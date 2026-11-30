<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

use Acme\Expenses\Adapter\Primary\Http\Routes;
use Mezzio\Application;
use Mezzio\MiddlewareFactory;
use Psr\Container\ContainerInterface;

return static function (Application $app, MiddlewareFactory $factory, ContainerInterface $container): void {
    foreach (Routes::all() as $route) {
        $app->route(
            $route['path'],
            $route['guard'] === null ? $route['handler'] : [$route['guard'], $route['handler']],
            [$route['method']],
            $route['name'],
        );
    }
};
