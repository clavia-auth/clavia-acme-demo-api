<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Expenses;

use Acme\Expenses\Domain\Expenses\ExpenseReport;
use Acme\Expenses\Domain\Expenses\ExpenseReportRepository;
use Acme\Expenses\Domain\Expenses\ReportId;
use Acme\Expenses\Domain\Identity\Caller;
use Override;

/**
 * {@see ReportAccess} from the scopes alone: everybody sees their own, whoever may approve sees the lot, and
 * nobody decides their own.
 *
 * It is deliberately crude — a manager here sees and decides every department's — because a scope says what an
 * application may ask for, never which report it may ask about. That is the whole of what the relationships
 * answer instead, and the two sit side by side so the difference can be seen in one place.
 */
final readonly class ScopeReportAccess implements ReportAccess
{
    /** Whoever may decide a report may read every report. */
    public const string APPROVE = 'approve:expenses';

    public function __construct(private ExpenseReportRepository $reports)
    {
    }

    #[Override]
    public function listFor(Caller $caller): array
    {
        return $caller->holds(self::APPROVE)
            ? $this->reports->all()
            : $this->reports->ofEmployee($caller->subject);
    }

    #[Override]
    public function one(Caller $caller, ReportId $id): ExpenseReport
    {
        $report = $this->reports->find($id);
        if ($report === null || (!$report->belongsTo($caller->subject) && !$caller->holds(self::APPROVE))) {
            throw ReportNotFound::here();
        }

        return $report;
    }

    #[Override]
    public function theirs(Caller $caller, ReportId $id): ExpenseReport
    {
        $report = $this->one($caller, $id);
        if (!$report->belongsTo($caller->subject)) {
            throw NotAllowed::theReportIsNotTheirs();
        }

        return $report;
    }

    #[Override]
    public function toDecide(Caller $caller, ReportId $id): ExpenseReport
    {
        $report = $this->one($caller, $id);
        if ($report->belongsTo($caller->subject)) {
            throw NotAllowed::nobodyDecidesTheirOwn();
        }

        return $report;
    }

    #[Override]
    public function recordFiled(ExpenseReport $report, Caller $filedBy): void
    {
        // Nothing to record: these answers are worked out from the token, every time.
    }

    #[Override]
    public function recordDeleted(ExpenseReport $report): void
    {
        // Nothing was recorded, so there is nothing to forget.
    }
}
