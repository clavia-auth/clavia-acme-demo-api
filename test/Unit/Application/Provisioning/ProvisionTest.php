<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Test\Unit\Application\Provisioning;

use Acme\Expenses\Application\Authorization\Relationship;
use Acme\Expenses\Application\Provisioning\AcmeBlueprint;
use Acme\Expenses\Application\Provisioning\AuthorizationBlueprint;
use Acme\Expenses\Application\Provisioning\Blueprint;
use Acme\Expenses\Application\Provisioning\Outcome;
use Acme\Expenses\Application\Provisioning\Provision;
use Acme\Expenses\Application\Provisioning\Provisioned;
use Acme\Expenses\Application\Provisioning\Resource;
use Acme\Expenses\Test\Support\Fake\FakeClaviaConfiguration;
use Acme\Expenses\Test\Support\Fake\InMemoryRelationships;
use Acme\Expenses\Test\Support\Fake\RefusingRelationships;
use Override;
use PHPUnit\Framework\TestCase;
use stdClass;

use function array_map;
use function print_r;

final class ProvisionTest extends TestCase
{
    private FakeClaviaConfiguration $clavia;
    private InMemoryRelationships $relationships;
    private Provision $provision;

    #[Override]
    protected function setUp(): void
    {
        $this->clavia = new FakeClaviaConfiguration();
        $this->relationships = new InMemoryRelationships();
        $this->provision = new Provision($this->clavia, $this->relationships);
    }

    public function testTheApiComesFirstThenTheRolesTheClientsThePeopleAndTheModel(): void
    {
        ($this->provision)($this->blueprint());

        self::assertSame([
            'API Acme Expenses API',
            'role employee',
            'role manager',
            'role finance',
            'role admin',
            'client Acme Expenses',
            'client Acme Expenses API',
            'user alice@acme.test',
            'user dave@acme.test',
            'user bob@acme.test',
            'user carol@acme.test',
            'user charlie@acme.test',
            'access the model',
        ], $this->clavia->calls);
    }

    public function testEveryRoleIsGivenItsPermissionsOnTheApiJustMade(): void
    {
        ($this->provision)($this->blueprint());

        self::assertSame(
            ['employee' => 'API_1', 'manager' => 'API_1', 'finance' => 'API_1', 'admin' => 'API_1'],
            $this->clavia->roleApis,
        );
    }

    public function testEveryPersonHoldsTheRolesOfTheCast(): void
    {
        ($this->provision)($this->blueprint());

        // The fake numbers what it makes in order: API_1, then the roles employee, manager, finance, admin.
        self::assertSame(
            [
                'alice@acme.test' => ['role_2'],
                'dave@acme.test' => ['role_2'],
                'bob@acme.test' => ['role_3'],
                'carol@acme.test' => ['role_4'],
                'charlie@acme.test' => ['role_5'],
            ],
            $this->clavia->userRoles,
        );
    }

    public function testTheApisOwnClientIsTheOneThatSpeaksForIt(): void
    {
        ($this->provision)($this->blueprint());

        // The machine client, never the web application's: a client speaks for one API, and the browser's does not.
        self::assertSame(['client_7'], $this->clavia->speakers);
    }

    public function testTheCompanysAuditorsAreRolesAndItsApproversCarryAnAmount(): void
    {
        ($this->provision)($this->blueprint());

        $company = $this->relationships->of('company', 'acme');
        self::assertSame(
            ['auditor', 'approver', 'auditor', 'approver'],
            array_map(static fn (Relationship $r): string => $r->relation, $company),
        );
        foreach ($company as $relationship) {
            self::assertSame('role', $relationship->subjectType);
            self::assertSame('member', $relationship->subjectRelation);
        }
        // Finance decides from the threshold up, an administrator from nothing up.
        self::assertSame(['threshold' => AcmeBlueprint::FINANCE_THRESHOLD], $company[1]->conditionContext);
        self::assertSame(['threshold' => 0], $company[3]->conditionContext);
        self::assertSame('large_amount', $company[1]->conditionName);
    }

    public function testATeamHasItsMembersAndItsManager(): void
    {
        ($this->provision)($this->blueprint());

        $field = $this->relationships->of('team', AcmeBlueprint::FIELD);
        // Alice and Bob are in it, and Bob manages it: three relationships, written once each.
        self::assertCount(3, $field);
        self::assertSame(
            ['member', 'member', 'manager'],
            array_map(static fn (Relationship $r): string => $r->relation, $field),
        );
        self::assertCount(1, $this->relationships->of('team', AcmeBlueprint::BACK_OFFICE));
    }

    public function testRunningItAgainWritesNoRelationshipTwice(): void
    {
        ($this->provision)($this->blueprint());
        $written = $this->relationships->written;

        // The fake refuses a relationship written twice, as OpenFGA does: a second run must notice.
        $report = ($this->provision)($this->blueprint());

        self::assertEquals($written, $this->relationships->written);
        self::assertSame(Outcome::Updated, $this->authorizationOf($report->items));
    }

    public function testAClaviaWithNoEngineLeavesTheRelationshipsAlone(): void
    {
        $this->clavia->hasAnEngine = false;

        $report = ($this->provision)($this->blueprint());

        self::assertSame([], $this->relationships->written);
        self::assertSame(Outcome::Skipped, $this->authorizationOf($report->items));
    }

    public function testWithoutTheApisOwnClientTheRelationshipsWait(): void
    {
        // The very first run: the client that writes them is one this run is making.
        $report = (new Provision($this->clavia))($this->blueprint());

        self::assertSame(Outcome::Skipped, $this->authorizationOf($report->items));
    }

    public function testTheAuthorizationApiSayingNothingLeavesTheRelationshipsForTheNextRun(): void
    {
        // The first run makes the client that writes them, and a shell grants it the Authorization API's scopes
        // after: until then the API's own client is refused a token, and the run says so rather than stopping.
        $relationships = new RefusingRelationships();

        $report = (new Provision($this->clavia, $relationships))($this->blueprint());

        self::assertSame(Outcome::Skipped, $this->authorizationOf($report->items));
        self::assertSame(Outcome::Updated, $this->modelOf($report->items));
    }

    public function testASecretIsHandedOutOnceWhenTheClientIsMade(): void
    {
        $first = ($this->provision)($this->blueprint());
        $second = ($this->provision)($this->blueprint());

        self::assertCount(2, $first->secrets());
        self::assertSame([], $second->secrets());
    }

    public function testRotatingGivesTheExistingClientsANewSecret(): void
    {
        ($this->provision)($this->blueprint());

        $report = ($this->provision)($this->blueprint(), true);

        self::assertCount(2, $report->secrets());
    }

    public function testASecretNeverShowsInADump(): void
    {
        $report = ($this->provision)($this->blueprint());

        self::assertStringNotContainsString('new-secret', print_r($report->secrets()[0], true));
    }

    private function blueprint(): Blueprint
    {
        return AcmeBlueprint::forHosts(
            'https://api.acme.test',
            'https://app.acme.test',
            new AuthorizationBlueprint(self::aModel()),
        );
    }

    /** Any model: what is in it is Clavia's and OpenFGA's to check, never this one's. */
    private static function aModel(): stdClass
    {
        $model = new stdClass();
        $model->schema_version = '1.1';

        return $model;
    }

    /** @param list<Provisioned> $items */
    private function modelOf(array $items): Outcome
    {
        $outcome = null;
        foreach ($items as $item) {
            if ($item->name === Provision::MODEL || $item->name === Provision::NO_ENGINE) {
                $outcome = $item->outcome;
            }
        }

        return $outcome ?? self::fail('The report says nothing about the model.');
    }

    /**
     * How the run left the relationships: the last thing it says about authorization, which is the relationships
     * themselves when it got that far and the model when it did not.
     *
     * @param list<Provisioned> $items
     */
    private function authorizationOf(array $items): Outcome
    {
        $outcome = null;
        foreach ($items as $item) {
            if ($item->resource === Resource::Authorization) {
                $outcome = $item->outcome;
            }
        }

        return $outcome ?? self::fail('The report says nothing about authorization.');
    }
}
