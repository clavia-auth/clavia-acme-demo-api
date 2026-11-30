<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Adapter\Primary\Http\Shared;

use Acme\Expenses\Application\Port\People;
use Acme\Expenses\Domain\Expenses\ExpenseReport;
use DateTimeInterface;

/**
 * How a report is written in an answer: the one shape, so a list and a single read never drift.
 *
 * Each person is written twice: the id, which is what the API decides on, and the name Clavia holds for them, for a
 * page to show. The names of a whole answer are asked for at once; a name nobody could give is null.
 */
final readonly class ReportDocument
{
    public function __construct(private People $people)
    {
    }

    /** @return array<string, mixed> */
    public function of(ExpenseReport $report): array
    {
        return $this->each([$report])[0];
    }

    /**
     * @param list<ExpenseReport> $reports
     * @return list<array<string, mixed>>
     */
    public function each(array $reports): array
    {
        $subjects = [];
        foreach ($reports as $report) {
            $subjects[] = $report->employee;
            if ($report->decidedBy !== null) {
                $subjects[] = $report->decidedBy;
            }
        }
        $names = $subjects === [] ? [] : $this->people->namesOf($subjects);

        $documents = [];
        foreach ($reports as $report) {
            $documents[] = [
                'id' => $report->id->value,
                'employee_id' => $report->employee,
                'employee_name' => $names[$report->employee] ?? null,
                'title' => $report->title,
                'amount' => $report->amount->amount,
                'currency' => $report->amount->currency,
                'status' => $report->status->value,
                'filed_at' => $report->filedAt->format(DateTimeInterface::RFC3339),
                'updated_at' => $report->updatedAt->format(DateTimeInterface::RFC3339),
                'decided_by_id' => $report->decidedBy,
                'decided_by_name' => $report->decidedBy === null ? null : ($names[$report->decidedBy] ?? null),
                'decided_at' => $report->decidedAt?->format(DateTimeInterface::RFC3339),
            ];
        }

        return $documents;
    }
}
