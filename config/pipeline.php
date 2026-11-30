<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

use Acme\Expenses\Adapter\Primary\Http\Handler\NotFoundHandler;
use Acme\Expenses\Adapter\Primary\Http\Middleware\ExpectedRefusals;
use Acme\Expenses\Adapter\Primary\Http\Middleware\LogRefusals;
use Acme\Expenses\Adapter\Primary\Http\Middleware\ProblemErrors;
use Mezzio\Application;
use Mezzio\MiddlewareFactory;
use Mezzio\Router\Middleware\DispatchMiddleware;
use Mezzio\Router\Middleware\MethodNotAllowedMiddleware;
use Mezzio\Router\Middleware\RouteMiddleware;
use Psr\Container\ContainerInterface;

/**
 * The pipeline: errors, the refusals it logs and the ones it expects, routing, 405, dispatch, 404.
 * Authentication is attached to routes in `config/routes.php`, never piped globally. There is no implicit HEAD
 * or OPTIONS middleware.
 */
return static function (Application $app, MiddlewareFactory $factory, ContainerInterface $container): void {
    $app->pipe(ProblemErrors::class);
    $app->pipe(LogRefusals::class);
    $app->pipe(ExpectedRefusals::class);
    $app->pipe(RouteMiddleware::class);
    $app->pipe(MethodNotAllowedMiddleware::class);
    $app->pipe(DispatchMiddleware::class);
    $app->pipe(NotFoundHandler::class);
};
