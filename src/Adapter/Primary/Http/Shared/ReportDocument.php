<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Adapter\Primary\Http\Shared;

use Acme\Expenses\Domain\Expenses\ExpenseReport;
use DateTimeInterface;

/** How a report is written in an answer: the one shape, so a list and a single read never drift. */
final readonly class ReportDocument
{
    /** @return array<string, mixed> */
    public static function of(ExpenseReport $report): array
    {
        return [
            'id' => $report->id->value,
            'employee' => $report->employee,
            'title' => $report->title,
            'amount' => $report->amount->amount,
            'currency' => $report->amount->currency,
            'status' => $report->status->value,
            'filed_at' => $report->filedAt->format(DateTimeInterface::RFC3339),
            'updated_at' => $report->updatedAt->format(DateTimeInterface::RFC3339),
            'decided_by' => $report->decidedBy,
            'decided_at' => $report->decidedAt?->format(DateTimeInterface::RFC3339),
        ];
    }

    /**
     * @param list<ExpenseReport> $reports
     * @return list<array<string, mixed>>
     */
    public static function each(array $reports): array
    {
        $documents = [];
        foreach ($reports as $report) {
            $documents[] = self::of($report);
        }

        return $documents;
    }
}
