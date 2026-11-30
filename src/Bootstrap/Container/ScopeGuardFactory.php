<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Bootstrap\Container;

use Acme\Expenses\Adapter\Primary\Http\Guards;
use Clavia\Sdk\Api\RequireAccessToken;
use Clavia\Sdk\Api\Requirements;
use Clavia\Sdk\Api\Verifier;
use GuzzleHttp\Psr7\HttpFactory;
use Psr\Container\ContainerInterface;
use RuntimeException;

use function sprintf;

/**
 * A guard per scope: a token for this API that carries the one the route needs, or RFC 6750's `insufficient_scope`
 * with a 403 before the handler runs. The SDK decides; this only says which scope the route is about.
 */
final class ScopeGuardFactory
{
    /** Which scope each guard requires, by the name the container knows it under. */
    private const array SCOPES = [
        Guards::READ_EXPENSES => 'read:expenses',
        Guards::WRITE_EXPENSES => 'write:expenses',
        Guards::APPROVE_EXPENSES => 'approve:expenses',
    ];

    public function __invoke(ContainerInterface $container, string $requestedName): RequireAccessToken
    {
        $scope = self::SCOPES[$requestedName]
            ?? throw new RuntimeException(sprintf('No scope is registered for the guard %s.', $requestedName));
        $psr17 = Services::get($container, HttpFactory::class);

        return new RequireAccessToken(
            Services::get($container, Verifier::class),
            Requirements::scopes($scope),
            $psr17,
            $psr17,
        );
    }
}
