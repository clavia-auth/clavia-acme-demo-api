<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Provisioning;

/** The two kinds of client the demo registers. */
enum ClientKind: string
{
    /** A confidential application signing people in (authorization code with PKCE, refresh tokens). */
    case WebApplication = 'web';
    /** A confidential application acting as itself (client credentials). */
    case Machine = 'machine';
}
