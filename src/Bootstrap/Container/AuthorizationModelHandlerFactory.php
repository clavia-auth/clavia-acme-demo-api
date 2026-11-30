<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Bootstrap\Container;

use Acme\Expenses\Adapter\Primary\Http\Handler\AuthorizationModelHandler;
use Acme\Expenses\Adapter\Primary\Http\Shared\Responder;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use RuntimeException;

use function dirname;
use function file_get_contents;

/** The model is read once, when the handler is made: it is the file the API ships, and it does not change. */
final class AuthorizationModelHandlerFactory
{
    public const string MODEL = '/resources/authorization/acme.fga';

    /**
     * @throws ContainerExceptionInterface
     */
    public function __invoke(ContainerInterface $container): AuthorizationModelHandler
    {
        $path = dirname(__DIR__, 3) . self::MODEL;
        $model = file_get_contents($path);
        if ($model === false) {
            throw new RuntimeException('The authorization model is not where the API ships it: ' . self::MODEL);
        }

        return new AuthorizationModelHandler($model, Services::get($container, Responder::class));
    }
}
