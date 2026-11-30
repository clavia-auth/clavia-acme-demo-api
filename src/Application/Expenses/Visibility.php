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
use Acme\Expenses\Domain\Shared\Clock;
use DateTimeImmutable;

/**
 * Which reports a caller may see, in one place.
 *
 * In this slice the answer comes from the scopes the token carries: everybody sees their own, and whoever may
 * approve sees the lot, because a queue nobody can read is a queue nobody can work. It is deliberately crude —
 * a manager here sees every department's — and it is the whole of what the fine-grained slice replaces: the same
 * three methods, answered by OpenFGA from the relationships between people and reports.
 *
 * A report the caller may not see is reported missing, never forbidden: the API does not confirm that somebody
 * else's report exists.
 */
final readonly class Visibility
{
    /** Whoever may decide a report may read every report. */
    public const string APPROVE = 'approve:expenses';

    public function __construct(private ExpenseReportRepository $reports, private Clock $clock)
    {
    }

    public function now(): DateTimeImmutable
    {
        return $this->clock->now();
    }

    /** @return list<ExpenseReport> */
    public function listFor(Caller $caller): array
    {
        return $caller->holds(self::APPROVE)
            ? $this->reports->all()
            : $this->reports->ofEmployee($caller->subject);
    }

    /** @throws ReportNotFound when there is none, or it is not this caller's to see. */
    public function one(Caller $caller, ReportId $id): ExpenseReport
    {
        $report = $this->reports->find($id);
        if ($report === null || (!$report->belongsTo($caller->subject) && !$caller->holds(self::APPROVE))) {
            throw ReportNotFound::here();
        }

        return $report;
    }

    /**
     * @throws ReportNotFound when there is none, or it is not this caller's to see.
     * @throws NotAllowed     when it is somebody else's.
     */
    public function theirs(Caller $caller, ReportId $id): ExpenseReport
    {
        $report = $this->one($caller, $id);
        if (!$report->belongsTo($caller->subject)) {
            throw NotAllowed::theReportIsNotTheirs();
        }

        return $report;
    }
}
