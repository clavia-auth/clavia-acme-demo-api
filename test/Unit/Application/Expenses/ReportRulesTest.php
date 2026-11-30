<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Test\Unit\Application\Expenses;

use Acme\Expenses\Application\Expenses\DecideReport;
use Acme\Expenses\Application\Expenses\FileReport;
use Acme\Expenses\Application\Expenses\ListReports;
use Acme\Expenses\Application\Expenses\NotAllowed;
use Acme\Expenses\Application\Expenses\ReadReport;
use Acme\Expenses\Application\Expenses\ReportNotFound;
use Acme\Expenses\Application\Expenses\SubmitReport;
use Acme\Expenses\Application\Expenses\ScopeReportAccess;
use Acme\Expenses\Domain\Expenses\ExpenseReport;
use Acme\Expenses\Domain\Expenses\ReportStatus;
use Acme\Expenses\Domain\Identity\Caller;
use Acme\Expenses\Test\Support\Fake\FrozenClock;
use Acme\Expenses\Test\Support\Fake\InMemoryExpenseReports;
use Acme\Expenses\Test\Support\Fake\SeededRandom;
use Override;
use PHPUnit\Framework\TestCase;

use function array_map;

/**
 * Who may do what with a report when the scopes alone decide ({@see ScopeReportAccess}): your own, the queue
 * for whoever may approve, and never your own to decide. The relationships answer the same questions from the
 * model instead, and these tests say what both must keep.
 */
final class ReportRulesTest extends TestCase
{
    private const string ALICE = 'alice';
    private const string BOB = 'bob';

    private InMemoryExpenseReports $reports;
    private FrozenClock $clock;
    private ScopeReportAccess $access;
    /** One source for the whole test: a fresh one would hand out the same identifier twice. */
    private SeededRandom $random;

    #[Override]
    protected function setUp(): void
    {
        $this->reports = new InMemoryExpenseReports();
        $this->clock = new FrozenClock();
        $this->random = new SeededRandom();
        $this->access = new ScopeReportAccess($this->reports);
    }

    public function testAnApplicationActingAsItselfFilesNoReport(): void
    {
        $this->expectException(NotAllowed::class);

        $this->file()(Caller::application('acme-expenses', ['write:expenses']), 'Taxi', 4200, 'EUR');
    }

    public function testAnEmployeeSeesTheirOwnAndNobodyElses(): void
    {
        $this->fileFor(self::ALICE, 'Taxi');
        $this->fileFor(self::BOB, 'Hotel');

        $hers = (new ListReports($this->access))($this->person(self::ALICE, ['read:expenses']));

        self::assertSame(['Taxi'], array_map(static fn (ExpenseReport $r): string => $r->title, $hers));
    }

    public function testWhoeverMayApproveSeesTheQueue(): void
    {
        $this->fileFor(self::ALICE, 'Taxi');
        $this->fileFor(self::BOB, 'Hotel');

        $all = (new ListReports($this->access))(
            $this->person(self::BOB, ['read:expenses', 'approve:expenses']),
        );

        self::assertCount(2, $all);
    }

    public function testSomebodyElsesReportIsReportedMissingRatherThanForbidden(): void
    {
        $hers = $this->fileFor(self::ALICE, 'Taxi');

        $this->expectException(ReportNotFound::class);

        (new ReadReport($this->access))($this->person(self::BOB, ['read:expenses']), $hers->id);
    }

    public function testOnlyTheEmployeeSubmitsTheirOwn(): void
    {
        $hers = $this->fileFor(self::ALICE, 'Taxi');
        $submit = new SubmitReport($this->reports, $this->access, $this->clock);

        $submitted = $submit($this->person(self::ALICE, ['write:expenses']), $hers->id);
        self::assertSame(ReportStatus::Submitted, $submitted->status);

        $theirs = $this->fileFor(self::BOB, 'Hotel');

        $this->expectException(NotAllowed::class);

        // Bob may approve, so he may see Alice's; seeing it is not holding it.
        $submit($this->person(self::ALICE, ['write:expenses', 'approve:expenses']), $theirs->id);
    }

    public function testNobodyDecidesTheirOwn(): void
    {
        $theirs = $this->fileFor(self::BOB, 'Hotel');
        $submit = new SubmitReport($this->reports, $this->access, $this->clock);
        $submit($this->person(self::BOB, ['write:expenses']), $theirs->id);

        $this->expectException(NotAllowed::class);

        (new DecideReport($this->reports, $this->access, $this->clock))(
            $this->person(self::BOB, ['approve:expenses']),
            $theirs->id,
            true,
        );
    }

    public function testADecisionIsRecordedAgainstWhoeverMadeIt(): void
    {
        $hers = $this->fileFor(self::ALICE, 'Taxi');
        $submit = new SubmitReport($this->reports, $this->access, $this->clock);
        $submit($this->person(self::ALICE, ['write:expenses']), $hers->id);
        $this->clock->moveTo('2026-03-05T09:00:00Z');

        $decided = (new DecideReport($this->reports, $this->access, $this->clock))(
            $this->person(self::BOB, ['approve:expenses']),
            $hers->id,
            false,
        );

        self::assertSame(ReportStatus::Rejected, $decided->status);
        self::assertSame(self::BOB, $decided->decidedBy);
        self::assertSame($decided->status, $this->reports->find($hers->id)?->status);
    }

    /** @param list<string> $scopes */
    private function person(string $subject, array $scopes): Caller
    {
        return Caller::person($subject, $scopes, null);
    }

    private function file(): FileReport
    {
        return new FileReport($this->reports, $this->access, $this->clock, $this->random);
    }

    private function fileFor(string $employee, string $title): ExpenseReport
    {
        return $this->file()($this->person($employee, ['write:expenses']), $title, 4200, 'EUR');
    }
}
