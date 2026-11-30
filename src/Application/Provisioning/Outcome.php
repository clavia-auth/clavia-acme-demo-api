<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Provisioning;

/** What provisioning did to one thing: it made it, or brought an existing one to the blueprint's state. */
enum Outcome: string
{
    case Created = 'created';
    case Updated = 'updated';
    case Skipped = 'skipped';
}
