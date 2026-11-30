<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Test\Support\Fake;

use Acme\Expenses\Domain\Expenses\ExpenseReport;
use Acme\Expenses\Domain\Expenses\ExpenseReportRepository;
use Acme\Expenses\Domain\Expenses\ReportId;
use Override;

use function array_values;
use function usort;

/** The reports in memory, with the real adapter's order: newest first, and a saved report replaces its own id. */
final class InMemoryExpenseReports implements ExpenseReportRepository
{
    /** @var array<string, ExpenseReport> */
    private array $reports = [];

    #[Override]
    public function save(ExpenseReport $report): void
    {
        $this->reports[$report->id->value] = $report;
    }

    #[Override]
    public function find(ReportId $id): ?ExpenseReport
    {
        return $this->reports[$id->value] ?? null;
    }

    #[Override]
    public function delete(ReportId $id): void
    {
        unset($this->reports[$id->value]);
    }

    #[Override]
    public function ofEmployee(string $employee): array
    {
        $theirs = [];
        foreach ($this->all() as $report) {
            if ($report->belongsTo($employee)) {
                $theirs[] = $report;
            }
        }

        return $theirs;
    }

    #[Override]
    public function all(): array
    {
        $reports = array_values($this->reports);
        usort($reports, static fn (ExpenseReport $a, ExpenseReport $b): int => $b->filedAt <=> $a->filedAt);

        return $reports;
    }
}
