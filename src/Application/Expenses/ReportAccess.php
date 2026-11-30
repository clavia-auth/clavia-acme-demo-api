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
use Acme\Expenses\Domain\Expenses\ReportId;
use Acme\Expenses\Domain\Identity\Caller;

/**
 * Who may do what with a report, in one place.
 *
 * Two answers to the same four questions, and the demo is about the difference:
 * {@see ScopeReportAccess} reads them off the scopes the token carries, and
 * {@see \Acme\Expenses\Adapter\Secondary\Authorization\RelationshipReportAccess} asks Clavia, which asks
 * OpenFGA from the relationships this API wrote. `ACME_AUTHORIZATION` says which one answers.
 *
 * A report the caller may not see is reported missing, never forbidden: the API does not confirm that somebody
 * else's report exists.
 */
interface ReportAccess
{
    /** @return list<ExpenseReport> the reports this caller may see, newest first */
    public function listFor(Caller $caller): array;

    /** @throws ReportNotFound when there is none, or it is not this caller's to see. */
    public function one(Caller $caller, ReportId $id): ExpenseReport;

    /**
     * The report, if this caller may change or submit it.
     *
     * @throws ReportNotFound when there is none, or it is not this caller's to see.
     * @throws NotAllowed     when it is not theirs to change.
     */
    public function theirs(Caller $caller, ReportId $id): ExpenseReport;

    /**
     * The report, if this caller may approve or reject it.
     *
     * @throws ReportNotFound when there is none, or it is not this caller's to see.
     * @throws NotAllowed     when deciding it is not theirs to do — their own report, or somebody else's team's.
     */
    public function toDecide(Caller $caller, ReportId $id): ExpenseReport;

    /** Record a newly filed report, so that later questions about it can be answered. */
    public function recordFiled(ExpenseReport $report, Caller $filedBy): void;

    /** Forget a deleted report: what was recorded of it answers no question any more. */
    public function recordDeleted(ExpenseReport $report): void;
}
