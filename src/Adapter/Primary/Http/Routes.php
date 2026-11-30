<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Adapter\Primary\Http;

use Acme\Expenses\Adapter\Primary\Http\Handler\HealthHandler;
use Acme\Expenses\Adapter\Primary\Http\Handler\MeHandler;
use Clavia\Sdk\Api\ProtectedResourceMetadata;
use Fig\Http\Message\RequestMethodInterface;

/**
 * Every route the API answers, in one table: `config/routes.php` registers it and a test keeps it equal to the
 * OpenAPI document (`docs/openapi/acme-api.yaml`). There is no implicit HEAD or OPTIONS: a route answers the methods
 * it lists.
 */
final class Routes
{
    /** RFC 9728: where a client learns which authorization server issues tokens for this API. */
    public const string METADATA_PATH = '/.well-known/oauth-protected-resource';

    /** @return list<array{method: string, path: string, name: string, handler: string, guard: ?string}> */
    public static function all(): array
    {
        return [
            [
                'method' => RequestMethodInterface::METHOD_GET,
                'path' => '/healthz',
                'name' => 'health',
                'handler' => HealthHandler::class,
                'guard' => null,
            ],
            [
                'method' => RequestMethodInterface::METHOD_GET,
                'path' => self::METADATA_PATH,
                'name' => 'protected-resource-metadata',
                'handler' => ProtectedResourceMetadata::class,
                'guard' => null,
            ],
            [
                'method' => RequestMethodInterface::METHOD_GET,
                'path' => '/v1/me',
                'name' => 'me',
                'handler' => MeHandler::class,
                'guard' => Guards::ANY_ACCESS_TOKEN,
            ],
        ];
    }
}
