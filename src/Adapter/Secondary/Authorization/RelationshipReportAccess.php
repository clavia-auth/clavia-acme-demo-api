<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Adapter\Secondary\Authorization;

use Acme\Expenses\Application\Authorization\Decisions;
use Acme\Expenses\Application\Authorization\Relationship;
use Acme\Expenses\Application\Authorization\Relationships;
use Acme\Expenses\Application\Expenses\NotAllowed;
use Acme\Expenses\Application\Expenses\ReportAccess;
use Acme\Expenses\Application\Expenses\ReportNotFound;
use Acme\Expenses\Application\Provisioning\AcmeBlueprint;
use Acme\Expenses\Domain\Expenses\ExpenseReport;
use Acme\Expenses\Domain\Expenses\ExpenseReportRepository;
use Acme\Expenses\Domain\Expenses\ReportId;
use Acme\Expenses\Domain\Identity\Caller;
use Acme\Expenses\Domain\Identity\CallerKind;
use Override;

use function usort;

/**
 * {@see ReportAccess} answered by Clavia, from the relationships this API wrote.
 *
 * The same four questions as {@see \Acme\Expenses\Application\Expenses\ScopeReportAccess}, and none of them
 * answered here: `viewer`, `writer` and `decider` are relations of the model
 * (`resources/authorization/acme.fga`), and who stands in them is OpenFGA's to work out from the report's
 * employee, their team and the company's auditors. The scope the token carries still has to be there — the
 * route's guard saw to that — but it no longer says *which* report.
 *
 * Only `true` is a yes: no answer is {@see \Acme\Expenses\Application\Expenses\NoDecision}, which the API
 * answers 503 with, and never a decision of its own.
 */
final readonly class RelationshipReportAccess implements ReportAccess
{
    public function __construct(
        private ExpenseReportRepository $reports,
        private Decisions $decisions,
        private Relationships $relationships,
    ) {
    }

    #[Override]
    public function listFor(Caller $caller): array
    {
        if ($caller->kind !== CallerKind::Person) {
            return [];
        }

        $found = [];
        foreach ($this->decisions->resources($caller->subject, AcmeBlueprint::VIEWER, AcmeBlueprint::REPORT) as $id) {
            // A relationship can outlive the report it names (a store kept while the demo's Redis was wiped), so
            // what the engine answers is read back from the API's own records, never trusted as a list of reports.
            $report = $this->reports->find(ReportId::fromString($id));
            if ($report !== null) {
                $found[] = $report;
            }
        }
        usort($found, static fn (ExpenseReport $a, ExpenseReport $b): int => $b->filedAt <=> $a->filedAt);

        return $found;
    }

    #[Override]
    public function one(Caller $caller, ReportId $id): ExpenseReport
    {
        $report = $this->reports->find($id);
        if ($report === null || !$this->may($caller, AcmeBlueprint::VIEWER, $report)) {
            throw ReportNotFound::here();
        }

        return $report;
    }

    #[Override]
    public function theirs(Caller $caller, ReportId $id): ExpenseReport
    {
        $report = $this->one($caller, $id);
        if (!$this->may($caller, AcmeBlueprint::WRITER, $report)) {
            throw NotAllowed::theReportIsNotTheirs();
        }

        return $report;
    }

    #[Override]
    public function toDecide(Caller $caller, ReportId $id): ExpenseReport
    {
        $report = $this->one($caller, $id);
        // The amount is the request's half of the condition the company's approvers are related under: finance
        // decides above one amount, an administrator above none, and a manager of the team whatever it is.
        $context = ['amount' => $report->amount->amount];
        if (!$this->may($caller, AcmeBlueprint::DECIDER, $report, $context)) {
            throw NotAllowed::theReportIsNotTheirsToDecide();
        }

        return $report;
    }

    #[Override]
    public function recordFiled(ExpenseReport $report, Caller $filedBy): void
    {
        $id = $report->id->value;
        $writes = [
            Relationship::of(AcmeBlueprint::REPORT, $id, AcmeBlueprint::EMPLOYEE, 'user', $report->employee),
            Relationship::of(
                AcmeBlueprint::REPORT,
                $id,
                AcmeBlueprint::COMPANY,
                AcmeBlueprint::COMPANY,
                AcmeBlueprint::COMPANY_ID,
            ),
        ];
        // Somebody the directory places in no team simply has no manager: the report is theirs and the company's.
        if ($filedBy->team !== null) {
            $writes[] = Relationship::of(
                AcmeBlueprint::REPORT,
                $id,
                AcmeBlueprint::OWNER_TEAM,
                AcmeBlueprint::TEAM,
                $filedBy->team,
            );
        }

        $this->relationships->write($writes);
    }

    #[Override]
    public function recordDeleted(ExpenseReport $report): void
    {
        // Everything written on the report goes with it. A relationship naming a report that no longer exists
        // grants nothing, but it is still a record of somebody's team and nobody's business to keep.
        $this->relationships->forget(AcmeBlueprint::REPORT, $report->id->value);
    }

    /** @param array<string, mixed> $context */
    private function may(Caller $caller, string $action, ExpenseReport $report, array $context = []): bool
    {
        // The model knows people. An application acting as itself files no report and decides none, and asking
        // about a type the model does not declare would be a request Clavia refuses.
        return $caller->kind === CallerKind::Person
            && $this->decisions->allows($caller->subject, $action, AcmeBlueprint::REPORT, $report->id->value, $context);
    }
}
