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

use function is_string;

/**
 * The seam between the SDK and the domain: an accepted access token becomes a {@see Caller}. Nothing inside the
 * hexagon imports `Clavia\Sdk`.
 */
final class CallerFromAccessToken
{
    public static function of(AccessToken $token): Caller
    {
        if ($token->machine) {
            return Caller::application($token->clientId ?? $token->sub ?? '', $token->scopes);
        }

        // `team` is a custom claim of this API, worked out by Clavia from the account's app_metadata, so the
        // API never asks a directory who somebody is: the token says.
        /** @var mixed $team */
        $team = $token->claims['team'] ?? null;

        return Caller::person($token->sub ?? '', $token->scopes, $token->acr, is_string($team) ? $team : null);
    }
}
