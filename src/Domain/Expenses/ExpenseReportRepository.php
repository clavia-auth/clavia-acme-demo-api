<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Domain\Expenses;

/**
 * Where the reports are kept. The port speaks the demo's language, never the storage's: `ofEmployee()`, not a query.
 * A saved report replaces the one with its identifier; the repository returns copies, so a change exists only once
 * saved.
 */
interface ExpenseReportRepository
{
    public function save(ExpenseReport $report): void;

    public function find(ReportId $id): ?ExpenseReport;

    /** Forget a report. Already forgotten is no error: the caller wanted it gone, and it is. */
    public function delete(ReportId $id): void;

    /** @return list<ExpenseReport> the employee's own, newest first */
    public function ofEmployee(string $employee): array;

    /** @return list<ExpenseReport> every report anyone filed, newest first */
    public function all(): array;
}
