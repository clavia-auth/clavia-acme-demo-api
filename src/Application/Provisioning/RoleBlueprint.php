<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Provisioning;

/** A role, with the values of the permissions it grants on the demo's API. */
final readonly class RoleBlueprint
{
    /** @param list<string> $permissions */
    public function __construct(public string $name, public string $description, public array $permissions)
    {
    }
}
