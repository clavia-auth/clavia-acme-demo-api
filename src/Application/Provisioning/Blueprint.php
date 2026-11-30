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

use function array_map;
use function in_array;
use function sprintf;

/** Everything the demo needs configured at Clavia, in one value that refuses to contradict itself. */
final readonly class Blueprint
{
    /**
     * @param list<RoleBlueprint> $roles
     * @param list<ClientBlueprint> $clients
     * @param list<UserBlueprint> $users
     */
    public function __construct(
        public ApiBlueprint $api,
        public array $roles,
        public array $clients,
        public array $users = [],
        /** Null on a Clavia that names no OpenFGA: the API then decides from the scopes alone. */
        public ?AuthorizationBlueprint $authorization = null,
    ) {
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
        $names = array_map(static fn (RoleBlueprint $role): string => $role->name, $roles);
        foreach ($users as $user) {
            foreach ($user->roles as $name) {
                if (!in_array($name, $names, true)) {
                    throw new InvalidValue(
                        sprintf('%s holds the role %s, which the blueprint does not define.', $user->email, $name),
                    );
                }
            }
        }
    }

    /** @return list<string> the teams the cast belongs to, each named once, in the order they first appear */
    public function teams(): array
    {
        $teams = [];
        foreach ($this->users as $user) {
            if ($user->team !== null && !in_array($user->team, $teams, true)) {
                $teams[] = $user->team;
            }
        }

        return $teams;
    }
}
