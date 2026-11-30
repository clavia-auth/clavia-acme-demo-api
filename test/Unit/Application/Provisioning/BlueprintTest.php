<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Test\Unit\Application\Provisioning;

use Acme\Expenses\Application\Provisioning\AcmeBlueprint;
use Acme\Expenses\Application\Provisioning\ApiBlueprint;
use Acme\Expenses\Application\Provisioning\Blueprint;
use Acme\Expenses\Application\Provisioning\ClientKind;
use Acme\Expenses\Application\Provisioning\PermissionBlueprint;
use Acme\Expenses\Application\Provisioning\RoleBlueprint;
use Acme\Expenses\Application\Provisioning\UserBlueprint;
use Acme\Expenses\Domain\Shared\InvalidValue;
use PHPUnit\Framework\TestCase;

final class BlueprintTest extends TestCase
{
    public function testARoleCannotGrantWhatTheApiDoesNotDefine(): void
    {
        $api = new ApiBlueprint(
            'https://api.acme.test',
            'API',
            [new PermissionBlueprint('read:expenses', 'Read')],
            true,
            'opaque',
        );

        $this->expectException(InvalidValue::class);

        new Blueprint($api, [new RoleBlueprint('manager', 'Manages', ['approve:expenses'])], []);
    }

    public function testAPersonCannotHoldARoleTheBlueprintDoesNotDefine(): void
    {
        $api = new ApiBlueprint('https://api.acme.test', 'API', [], true, 'opaque');

        $this->expectException(InvalidValue::class);

        new Blueprint($api, [], [], [new UserBlueprint('zed@acme.test', 'Zed', 'Zed', ['admin'])]);
    }

    public function testTheCastHoldsOneRoleEach(): void
    {
        $users = AcmeBlueprint::forHosts('https://api.acme.test', 'https://app.acme.test')->users;

        self::assertSame(
            [
                'alice@acme.test' => ['employee'],
                'dave@acme.test' => ['employee'],
                'bob@acme.test' => ['manager'],
                'carol@acme.test' => ['finance'],
                'charlie@acme.test' => ['admin'],
            ],
            array_combine(
                array_map(static fn (UserBlueprint $user): string => $user->email, $users),
                array_map(static fn (UserBlueprint $user): array => $user->roles, $users),
            ),
        );
    }

    public function testTheCastIsInTwoTeamsAndOnlyOneOfThemHasAManagerHere(): void
    {
        $blueprint = AcmeBlueprint::forHosts('https://api.acme.test', 'https://app.acme.test');

        self::assertSame([AcmeBlueprint::FIELD, AcmeBlueprint::BACK_OFFICE], $blueprint->teams());
        $managers = [];
        foreach ($blueprint->users as $user) {
            if ($user->managesTheTeam) {
                $managers[] = $user->email;
            }
        }
        // Bob manages the field team, so he decides Alice's reports and not Dave's: the point of the model.
        self::assertSame(['bob@acme.test'], $managers);
    }

    public function testTheApiAsksClaviaForTheTeamAsAClaim(): void
    {
        $claims = AcmeBlueprint::forHosts('https://api.acme.test', 'https://app.acme.test')->api->claims;

        self::assertCount(1, $claims);
        self::assertSame('team', $claims[0]->name);
        self::assertSame('app_metadata.team', $claims[0]->source);
    }

    public function testTheDemoBlueprintHoldsTogether(): void
    {
        $blueprint = AcmeBlueprint::forHosts('https://api.acme.test', 'https://app.acme.test');

        self::assertSame('https://api.acme.test', $blueprint->api->identifier);
        self::assertSame(
            ['employee', 'manager', 'finance', 'admin'],
            array_map(static fn ($role) => $role->name, $blueprint->roles),
        );
        self::assertTrue($blueprint->api->enforceRoles);
        self::assertSame('opaque', $blueprint->api->accessTokenFormat);
    }

    public function testTheApplicationsUrisDeriveFromItsOrigin(): void
    {
        $blueprint = AcmeBlueprint::forHosts('https://api.acme.test', 'https://app.acme.test/');
        $web = $blueprint->clients[0];

        self::assertSame(ClientKind::WebApplication, $web->kind);
        self::assertSame(['https://app.acme.test/auth/callback'], $web->redirectUris);
        self::assertSame(['https://app.acme.test/'], $web->postLogoutRedirectUris);
        self::assertSame('https://app.acme.test/auth/backchannel-logout', $web->backChannelLogoutUri);
    }

    public function testTheMachineClientHasNoRedirectUris(): void
    {
        $machine = AcmeBlueprint::forHosts('https://api.acme.test', 'https://app.acme.test')->clients[1];

        self::assertSame(ClientKind::Machine, $machine->kind);
        self::assertSame([], $machine->redirectUris);
    }
}
