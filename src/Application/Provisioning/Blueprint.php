<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Provisioning;

use Acme\Expenses\Domain\Shared\InvalidValue;

use function in_array;
use function sprintf;

/** Everything the demo needs configured at Clavia, in one value that refuses to contradict itself. */
final readonly class Blueprint
{
    /**
     * @param list<RoleBlueprint> $roles
     * @param list<ClientBlueprint> $clients
     */
    public function __construct(public ApiBlueprint $api, public array $roles, public array $clients)
    {
        $defined = $api->permissionValues();
        foreach ($roles as $role) {
            foreach ($role->permissions as $permission) {
                if (!in_array($permission, $defined, true)) {
                    throw new InvalidValue(
                        sprintf('The role %s grants %s, which the API does not define.', $role->name, $permission),
                    );
                }
            }
        }
    }
}
