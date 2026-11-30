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

    /** The types and relations of the authorization model, for whoever writes a relationship or asks a question. */
    public const string REPORT = 'report';
    public const string TEAM = 'team';
    public const string COMPANY = 'company';
    public const string EMPLOYEE = 'employee';
    public const string OWNER_TEAM = 'owner_team';
    public const string VIEWER = 'viewer';
    public const string WRITER = 'writer';
    public const string DECIDER = 'decider';

    /** The one company of the demo: every report belongs to it, and its auditors are roles. */
    public const string COMPANY_ID = 'acme';

    /** What finance may decide from, in cents: five hundred euros. */
    public const int FINANCE_THRESHOLD = 50_000;

    /** The password of every person of the cast: public, for a demo on a laptop. */
    public const string DEMO_PASSWORD = 'acme-demo-password';

    /** @return list<string> */
    public static function permissionValues(): array
    {
        return array_keys(self::PERMISSIONS);
    }

    /** The teams of the demo: one with a manager, one without, so "their own team's" can be seen to mean it. */
    public const string FIELD = 'field';
    public const string BACK_OFFICE = 'back-office';

    public static function forHosts(
        string $apiAudience,
        string $appUrl,
        ?AuthorizationBlueprint $authorization = null,
    ): Blueprint {
        $permissions = [];
        foreach (self::PERMISSIONS as $value => $description) {
            $permissions[] = new PermissionBlueprint($value, $description);
        }
        $app = rtrim($appUrl, '/');

        return new Blueprint(
            // Opaque tokens: introspection makes a revocation and a logout take effect at once, which the demo shows.
            new ApiBlueprint($apiAudience, 'Acme Expenses API', $permissions, true, 'opaque', [
                // Clavia works it out from the account at every issuance, so the API never asks a directory
                // who somebody is: the token says which team they are in.
                new ClaimBlueprint('team', 'app_metadata.team'),
            ]),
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
                new UserBlueprint('alice@acme.test', 'Alice', 'Martin', ['employee'], self::FIELD),
                new UserBlueprint('dave@acme.test', 'Dave', 'Lefevre', ['employee'], self::BACK_OFFICE),
                new UserBlueprint('bob@acme.test', 'Bob', 'Durand', ['manager'], self::FIELD, true),
                new UserBlueprint('carol@acme.test', 'Carol', 'Bernard', ['finance']),
                new UserBlueprint('charlie@acme.test', 'Charlie', 'Petit', ['admin']),
            ],
            $authorization,
        );
    }
}
