<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Adapter\Primary\Http;

/** The names of the middleware that guard a route, as the container knows them. */
final class Guards
{
    /** A valid access token for this API, whatever it may do. */
    public const string ANY_ACCESS_TOKEN = 'guard.any-access-token';
}
