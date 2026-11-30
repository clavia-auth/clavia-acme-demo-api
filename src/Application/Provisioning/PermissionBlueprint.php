<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Provisioning;

/** A permission an API defines: a scope a token may carry for it. */
final readonly class PermissionBlueprint
{
    public function __construct(public string $value, public string $description)
    {
    }
}
