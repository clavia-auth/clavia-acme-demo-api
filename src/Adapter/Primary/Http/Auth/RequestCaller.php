<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Adapter\Primary\Http\Auth;

use Acme\Expenses\Domain\Identity\Caller;
use Clavia\Sdk\Api\AccessToken;
use LogicException;
use Psr\Http\Message\ServerRequestInterface;

/** Who a guarded request acts for. The guard put the token there; a route without one never reaches a handler. */
final readonly class RequestCaller
{
    public static function of(ServerRequestInterface $request): Caller
    {
        $token = $request->getAttribute(AccessToken::class);
        if (!$token instanceof AccessToken) {
            throw new LogicException('The access token guard runs before this handler.');
        }

        return CallerFromAccessToken::of($token);
    }
}
