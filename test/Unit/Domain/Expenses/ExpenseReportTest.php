<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Test\Unit\Domain\Expenses;

use Acme\Expenses\Domain\Expenses\ExpenseReport;
use Acme\Expenses\Domain\Expenses\InvalidTransition;
use Acme\Expenses\Domain\Expenses\Money;
use Acme\Expenses\Domain\Expenses\ReportId;
use Acme\Expenses\Domain\Expenses\ReportStatus;
use Acme\Expenses\Domain\Shared\InvalidValue;
use Acme\Expenses\Test\Support\Fake\SeededRandom;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

use function str_repeat;

/** What a report allows from where it stands, whoever is asking. */
final class ExpenseReportTest extends TestCase
{
    private const string EMPLOYEE = 'alice';
    private const string MANAGER = 'bob';

    public function testAFiledReportIsADraftNobodyHasDecided(): void
    {
        $report = $this->draft();

        self::assertSame(ReportStatus::Draft, $report->status);
        self::assertNull($report->decidedBy);
        self::assertNull($report->decidedAt);
        self::assertTrue($report->belongsTo(self::EMPLOYEE));
    }

    public function testATitleIsTrimmedAndBounded(): void
    {
        self::assertSame('Taxi', $this->draft('  Taxi  ')->title);

        $this->expectException(InvalidValue::class);

        $this->draft(str_repeat('a', ExpenseReport::TITLE_LIMIT + 1));
    }

    public function testADraftIsSubmittedOnce(): void
    {
        $submitted = $this->draft()->submit($this->at('2026-03-04T10:00:00Z'));

        self::assertSame(ReportStatus::Submitted, $submitted->status);
        self::assertEquals($this->at('2026-03-04T10:00:00Z'), $submitted->updatedAt);
        self::assertEquals($this->at('2026-03-04T09:00:00Z'), $submitted->filedAt);

        $this->expectException(InvalidTransition::class);

        $submitted->submit($this->at('2026-03-04T11:00:00Z'));
    }

    public function testOnlyASubmittedReportIsDecided(): void
    {
        $decided = $this->draft()
            ->submit($this->at('2026-03-04T10:00:00Z'))
            ->approve(self::MANAGER, $this->at('2026-03-04T11:00:00Z'));

        self::assertSame(ReportStatus::Approved, $decided->status);
        self::assertTrue($decided->status->isDecided());
        self::assertSame(self::MANAGER, $decided->decidedBy);
        self::assertEquals($this->at('2026-03-04T11:00:00Z'), $decided->decidedAt);

        $this->expectException(InvalidTransition::class);

        $decided->reject(self::MANAGER, $this->at('2026-03-04T12:00:00Z'));
    }

    public function testADraftCannotBeApproved(): void
    {
        $this->expectException(InvalidTransition::class);

        $this->draft()->approve(self::MANAGER, $this->at('2026-03-04T10:00:00Z'));
    }

    public function testASubmittedReportIsNoLongerTheEmployeesToChange(): void
    {
        $submitted = $this->draft()->submit($this->at('2026-03-04T10:00:00Z'));

        $this->expectException(InvalidTransition::class);

        $submitted->change('Taxi home', Money::of(2500, 'EUR'), $this->at('2026-03-04T11:00:00Z'));
    }

    public function testADraftIsChangedWhileItIsOne(): void
    {
        $changed = $this->draft()->change('Taxi home', Money::of(2500, 'EUR'), $this->at('2026-03-04T10:00:00Z'));

        self::assertSame('Taxi home', $changed->title);
        self::assertSame(2500, $changed->amount->amount);
        self::assertSame(ReportStatus::Draft, $changed->status);
    }

    public function testADraftLetsGoOfItselfAndNothingElseDoes(): void
    {
        $draft = $this->draft();

        self::assertSame($draft->id, $draft->discard(), 'The id to forget comes from the report itself.');

        foreach ([
            'submitted' => $draft->submit($this->at('2026-03-04T10:00:00Z')),
            'approved' => $draft->submit($this->at('2026-03-04T10:00:00Z'))
                ->approve(self::MANAGER, $this->at('2026-03-04T11:00:00Z')),
            'rejected' => $draft->submit($this->at('2026-03-04T10:00:00Z'))
                ->reject(self::MANAGER, $this->at('2026-03-04T11:00:00Z')),
        ] as $status => $report) {
            try {
                $report->discard();
                self::fail('A ' . $status . ' report let go of itself.');
            } catch (InvalidTransition $refused) {
                self::assertStringContainsString($status, $refused->getMessage());
            }
        }
    }

    private function draft(string $title = 'Taxi to the airport'): ExpenseReport
    {
        return ExpenseReport::file(
            ReportId::generate(new SeededRandom()),
            self::EMPLOYEE,
            $title,
            Money::of(4200, 'EUR'),
            $this->at('2026-03-04T09:00:00Z'),
        );
    }

    private function at(string $instant): DateTimeImmutable
    {
        return new DateTimeImmutable($instant);
    }
}
