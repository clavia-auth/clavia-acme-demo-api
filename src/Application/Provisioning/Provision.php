<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Provisioning;

use Acme\Expenses\Application\Port\ClaviaConfiguration;

/**
 * Brings Clavia to the blueprint: the API and its permissions first, then the roles that grant them, then the
 * clients, then the people and the roles they hold. Nothing here knows how Clavia is reached.
 */
final readonly class Provision
{
    public function __construct(private ClaviaConfiguration $clavia)
    {
    }

    public function __invoke(Blueprint $blueprint, bool $rotateSecrets = false): ProvisioningReport
    {
        $api = $this->clavia->ensureApi($blueprint->api);
        $done = [$api];
        $roleIds = [];
        foreach ($blueprint->roles as $role) {
            $made = $this->clavia->ensureRole($role, $api->id);
            $roleIds[$role->name] = $made->id;
            $done[] = $made;
        }
        foreach ($blueprint->clients as $client) {
            $done[] = $this->clavia->ensureClient($client, $rotateSecrets);
        }
        foreach ($blueprint->users as $user) {
            $ids = [];
            foreach ($user->roles as $name) {
                $ids[] = $roleIds[$name];
            }
            $done[] = $this->clavia->ensureUser($user, $ids);
        }

        return new ProvisioningReport($done);
    }
}
