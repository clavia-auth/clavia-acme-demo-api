<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Provisioning;

/** The kinds of thing provisioning makes at Clavia. */
enum Resource: string
{
    case Api = 'API';
    case Role = 'role';
    case Client = 'client';
    case User = 'user';
    case Authorization = 'access';
}
