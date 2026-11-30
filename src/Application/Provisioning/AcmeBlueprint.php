<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Provisioning;

use function rtrim;

/**
 * The demo's configuration at Clavia, the one place it is written down: docs/configuration.md explains each choice.
 */
final class AcmeBlueprint
{
    /** The permissions of the Acme Expenses API, and what each lets a token do. */
    public const array PERMISSIONS = [
        'read:expenses' => 'Read the expense reports you may see',
        'write:expenses' => 'Create and edit your own expense reports',
        'approve:expenses' => 'Approve or reject expense reports',
        'export:expenses' => 'Export approved expense reports to accounting',
    ];

    /** The password of every person of the cast: public, for a demo on a laptop. */
    public const string DEMO_PASSWORD = 'acme-demo-password';

    /** @return list<string> */
    public static function permissionValues(): array
    {
        return array_keys(self::PERMISSIONS);
    }

    public static function forHosts(string $apiAudience, string $appUrl): Blueprint
    {
        $permissions = [];
        foreach (self::PERMISSIONS as $value => $description) {
            $permissions[] = new PermissionBlueprint($value, $description);
        }
        $app = rtrim($appUrl, '/');

        return new Blueprint(
            // Opaque tokens: introspection makes a revocation and a logout take effect at once, which the demo shows.
            new ApiBlueprint($apiAudience, 'Acme Expenses API', $permissions, true, 'opaque'),
            [
                new RoleBlueprint('employee', 'Files expense reports', ['read:expenses', 'write:expenses']),
                new RoleBlueprint(
                    'manager',
                    'Files expense reports and approves their team\'s',
                    ['read:expenses', 'write:expenses', 'approve:expenses'],
                ),
                new RoleBlueprint(
                    'finance',
                    'Approves large amounts and exports to accounting',
                    ['read:expenses', 'approve:expenses', 'export:expenses'],
                ),
                new RoleBlueprint('admin', 'Everything the API offers', self::permissionValues()),
            ],
            [
                new ClientBlueprint(
                    'Acme Expenses',
                    ClientKind::WebApplication,
                    [$app . '/auth/callback'],
                    [$app . '/'],
                    $app . '/auth/backchannel-logout',
                ),
                // Introspects the opaque tokens and, later, speaks for the API at the Authorization API.
                new ClientBlueprint('Acme Expenses API', ClientKind::Machine),
            ],
            [
                new UserBlueprint('alice@acme.test', 'Alice', 'Martin', ['employee']),
                new UserBlueprint('bob@acme.test', 'Bob', 'Durand', ['manager']),
                new UserBlueprint('carol@acme.test', 'Carol', 'Bernard', ['finance']),
                new UserBlueprint('mallaury@acme.test', 'Mallaury', 'Petit', ['admin']),
            ],
        );
    }
}
