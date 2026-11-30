<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Test\Unit\Adapter\Secondary\Authorization;

use Acme\Expenses\Adapter\Secondary\Authorization\RelationshipReportAccess;
use Acme\Expenses\Application\Authorization\Relationship;
use Acme\Expenses\Application\Expenses\NoDecision;
use Acme\Expenses\Application\Expenses\NotAllowed;
use Acme\Expenses\Application\Expenses\ReportNotFound;
use Acme\Expenses\Application\Provisioning\AcmeBlueprint;
use Acme\Expenses\Domain\Expenses\ExpenseReport;
use Acme\Expenses\Domain\Expenses\Money;
use Acme\Expenses\Domain\Expenses\ReportId;
use Acme\Expenses\Domain\Identity\Caller;
use Acme\Expenses\Test\Support\Fake\FakeDecisions;
use Acme\Expenses\Test\Support\Fake\InMemoryExpenseReports;
use Acme\Expenses\Test\Support\Fake\InMemoryRelationships;
use Acme\Expenses\Test\Support\Fake\SeededRandom;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\TestCase;

use function array_map;

/** The questions the API asks when the relationships decide, and what it does with each answer. */
final class RelationshipReportAccessTest extends TestCase
{
    private const string ALICE = 'alice';
    private const string BOB = 'bob';

    private InMemoryExpenseReports $reports;
    private InMemoryRelationships $relationships;
    private FakeDecisions $decisions;
    private RelationshipReportAccess $access;
    private ExpenseReport $report;

    #[Override]
    protected function setUp(): void
    {
        $this->reports = new InMemoryExpenseReports();
        $this->relationships = new InMemoryRelationships();
        $this->decisions = new FakeDecisions();
        $this->access = new RelationshipReportAccess($this->reports, $this->decisions, $this->relationships);
        $this->report = ExpenseReport::file(
            ReportId::generate(new SeededRandom()),
            self::ALICE,
            'Taxi to the airport',
            Money::of(4200, 'EUR'),
            new DateTimeImmutable('2026-03-04T09:00:00Z'),
        );
        $this->reports->save($this->report);
    }

    public function testFilingWritesWhoItBelongsTo(): void
    {
        $this->access->recordFiled($this->report, $this->person(self::ALICE, AcmeBlueprint::FIELD));

        $written = $this->relationships->of(AcmeBlueprint::REPORT, $this->report->id->value);
        self::assertSame(
            [AcmeBlueprint::EMPLOYEE, AcmeBlueprint::COMPANY, AcmeBlueprint::OWNER_TEAM],
            array_map(static fn (Relationship $r): string => $r->relation, $written),
        );
        self::assertSame(AcmeBlueprint::FIELD, $written[2]->subjectId);
    }

    public function testSomebodyInNoTeamFilesAReportWithNoTeam(): void
    {
        $this->access->recordFiled($this->report, $this->person(self::ALICE, null));

        self::assertCount(2, $this->relationships->of(AcmeBlueprint::REPORT, $this->report->id->value));
    }

    public function testThrowingAReportAwayForgetsEverythingWrittenOnIt(): void
    {
        $this->access->recordFiled($this->report, $this->person(self::ALICE, AcmeBlueprint::FIELD));
        $other = $this->filed('other-report');
        $this->access->recordFiled($other, $this->person(self::BOB, AcmeBlueprint::FIELD));

        $this->access->recordDeleted($this->report);

        self::assertSame([], $this->relationships->of(AcmeBlueprint::REPORT, $this->report->id->value));
        self::assertCount(3, $this->relationships->of(AcmeBlueprint::REPORT, $other->id->value), "Nobody else's.");
    }

    public function testAReportNobodyMayViewIsMissing(): void
    {
        $this->expectException(ReportNotFound::class);

        $this->access->one($this->person(self::BOB, null), $this->report->id);
    }

    public function testViewingIsNotEnoughToChangeOrToDecide(): void
    {
        $this->decisions->allow(self::BOB, AcmeBlueprint::VIEWER, AcmeBlueprint::REPORT, $this->report->id->value);

        self::assertSame($this->report->id, $this->access->one($this->person(self::BOB, null), $this->report->id)->id);

        $this->expectException(NotAllowed::class);

        $this->access->theirs($this->person(self::BOB, null), $this->report->id);
    }

    public function testDecidingAsksWithTheAmountTheConditionReads(): void
    {
        $id = $this->report->id->value;
        $this->decisions->allow(self::BOB, AcmeBlueprint::VIEWER, AcmeBlueprint::REPORT, $id);
        $this->decisions->allow(self::BOB, AcmeBlueprint::DECIDER, AcmeBlueprint::REPORT, $id);

        $decided = $this->access->toDecide($this->person(self::BOB, null), $this->report->id);

        self::assertSame($this->report->id, $decided->id);
        $last = $this->decisions->asked[1];
        self::assertSame(AcmeBlueprint::DECIDER, $last['action']);
        self::assertSame(['amount' => 4200], $last['context']);
    }

    public function testTheListIsWhatTheEngineNamesAndThisApiStillHas(): void
    {
        $this->decisions->allow(self::BOB, AcmeBlueprint::VIEWER, AcmeBlueprint::REPORT, $this->report->id->value);
        // A relationship can outlive its report; the engine naming one proves nothing about this API's records.
        $this->decisions->allow(self::BOB, AcmeBlueprint::VIEWER, AcmeBlueprint::REPORT, ReportId::generate(
            new SeededRandom(7),
        )->value);

        $found = $this->access->listFor($this->person(self::BOB, null));

        self::assertCount(1, $found);
        self::assertSame($this->report->id->value, $found[0]->id->value);
    }

    public function testNoAnswerIsNeverAYes(): void
    {
        $this->decisions->down = true;

        $this->expectException(NoDecision::class);

        $this->access->one($this->person(self::ALICE, AcmeBlueprint::FIELD), $this->report->id);
    }

    public function testAnApplicationActingAsItselfStandsInNoRelation(): void
    {
        $this->expectException(ReportNotFound::class);

        $this->access->one(Caller::application('acme-expenses', ['read:expenses']), $this->report->id);
    }

    /** Another report of somebody else's, filed and recorded, to show that only one is forgotten. */
    private function filed(string $title): ExpenseReport
    {
        $report = ExpenseReport::file(
            // Another seed, or it would be the same identifier as the report under test.
            ReportId::generate(new SeededRandom(7)),
            self::BOB,
            $title,
            Money::of(1500, 'EUR'),
            new DateTimeImmutable('2026-03-05T09:00:00Z'),
        );
        $this->reports->save($report);

        return $report;
    }

    private function person(string $subject, ?string $team): Caller
    {
        return Caller::person($subject, ['read:expenses', 'write:expenses', 'approve:expenses'], null, $team);
    }
}
