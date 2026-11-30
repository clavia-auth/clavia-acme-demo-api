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
use Acme\Expenses\Application\Provisioning\Outcome;
use Acme\Expenses\Application\Provisioning\Provision;
use Acme\Expenses\Test\Support\Fake\FakeClaviaConfiguration;
use Override;
use PHPUnit\Framework\TestCase;

final class ProvisionTest extends TestCase
{
    private FakeClaviaConfiguration $clavia;
    private Provision $provision;

    #[Override]
    protected function setUp(): void
    {
        $this->clavia = new FakeClaviaConfiguration();
        $this->provision = new Provision($this->clavia);
    }

    public function testTheApiComesFirstThenTheRolesThenTheClientsThenThePeople(): void
    {
        ($this->provision)(AcmeBlueprint::forHosts('https://api.acme.test', 'https://app.acme.test'));

        self::assertSame([
            'API Acme Expenses API',
            'role employee',
            'role manager',
            'role finance',
            'role admin',
            'client Acme Expenses',
            'client Acme Expenses API',
            'user alice@acme.test',
            'user bob@acme.test',
            'user carol@acme.test',
            'user mallaury@acme.test',
        ], $this->clavia->calls);
    }

    public function testEveryPersonHoldsTheRolesOfTheCast(): void
    {
        ($this->provision)(AcmeBlueprint::forHosts('https://api.acme.test', 'https://app.acme.test'));

        // The fake numbers what it makes in order: API_1, then the roles employee, manager, finance, admin.
        self::assertSame(
            [
                'alice@acme.test' => ['role_2'],
                'bob@acme.test' => ['role_3'],
                'carol@acme.test' => ['role_4'],
                'mallaury@acme.test' => ['role_5'],
            ],
            $this->clavia->userRoles,
        );
    }

    public function testEveryRoleIsGivenItsPermissionsOnTheApiJustMade(): void
    {
        ($this->provision)(AcmeBlueprint::forHosts('https://api.acme.test', 'https://app.acme.test'));

        self::assertSame(
            ['employee' => 'API_1', 'manager' => 'API_1', 'finance' => 'API_1', 'admin' => 'API_1'],
            $this->clavia->roleApis,
        );
    }

    public function testASecretIsHandedOutOnceWhenTheClientIsMade(): void
    {
        $first = ($this->provision)(AcmeBlueprint::forHosts('https://api.acme.test', 'https://app.acme.test'));
        $second = ($this->provision)(AcmeBlueprint::forHosts('https://api.acme.test', 'https://app.acme.test'));

        self::assertCount(2, $first->secrets());
        self::assertSame([], $second->secrets());
        foreach ($second->items as $item) {
            self::assertSame(Outcome::Updated, $item->outcome);
        }
    }

    public function testRotatingGivesTheExistingClientsANewSecret(): void
    {
        $blueprint = AcmeBlueprint::forHosts('https://api.acme.test', 'https://app.acme.test');
        ($this->provision)($blueprint);

        $report = ($this->provision)($blueprint, true);

        self::assertCount(2, $report->secrets());
    }

    public function testASecretNeverShowsInADump(): void
    {
        $report = ($this->provision)(AcmeBlueprint::forHosts('https://api.acme.test', 'https://app.acme.test'));

        self::assertStringNotContainsString('new-secret', print_r($report->secrets()[0], true));
    }
}
