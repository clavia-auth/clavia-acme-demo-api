<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Domain\Expenses;

use Acme\Expenses\Domain\Shared\InvalidValue;
use DateTimeImmutable;

use function mb_strlen;
use function trim;

/**
 * One expense report: what an employee spent, and where the claim stands.
 *
 * The aggregate owns its own transitions and nothing else. **Who** may submit, approve or reject is not decided
 * here: that is the application's, and in the fine-grained slice OpenFGA's. What is decided here is what the
 * report's state allows at all — a draft cannot be approved, a decided report cannot be decided twice — because
 * that holds whoever is asking.
 */
final readonly class ExpenseReport
{
    public const int TITLE_LIMIT = 120;

    private function __construct(
        public ReportId $id,
        /** The `sub` of the employee the report belongs to, as Clavia issued it. */
        public string $employee,
        public string $title,
        public Money $amount,
        public ReportStatus $status,
        public DateTimeImmutable $filedAt,
        public DateTimeImmutable $updatedAt,
        /** The `sub` of whoever approved or rejected it, null until then. */
        public ?string $decidedBy,
        public ?DateTimeImmutable $decidedAt,
    ) {
    }

    public static function file(
        ReportId $id,
        string $employee,
        string $title,
        Money $amount,
        DateTimeImmutable $now,
    ): self {
        return new self($id, $employee, self::checked($title), $amount, ReportStatus::Draft, $now, $now, null, null);
    }

    /**
     * Restore one as it was stored. The storage adapter's door: it states what is, and checks nothing a transition
     * would have checked when it happened.
     */
    public static function asStored(
        ReportId $id,
        string $employee,
        string $title,
        Money $amount,
        ReportStatus $status,
        DateTimeImmutable $filedAt,
        DateTimeImmutable $updatedAt,
        ?string $decidedBy,
        ?DateTimeImmutable $decidedAt,
    ): self {
        return new self($id, $employee, $title, $amount, $status, $filedAt, $updatedAt, $decidedBy, $decidedAt);
    }

    /** @throws InvalidTransition when the report has left the employee's hands. */
    public function change(string $title, Money $amount, DateTimeImmutable $now): self
    {
        if ($this->status !== ReportStatus::Draft) {
            throw InvalidTransition::from($this->status, 'changed');
        }

        return new self(
            $this->id,
            $this->employee,
            self::checked($title),
            $amount,
            $this->status,
            $this->filedAt,
            $now,
            null,
            null,
        );
    }

    /**
     * The id to forget, from a report that may be forgotten.
     *
     * A draft is the employee's own note, and theirs to throw away. Once it is submitted somebody else has been
     * asked to act on it, and a report that has been decided is the record of that decision: neither is the
     * employee's to erase. Nothing but this answers the question, and the result is the only way to name what to
     * delete, so no caller can delete a report the report itself has not let go of — and a caller that asked and
     * then ignored the answer is an unused call, which the static analysis refuses.
     *
     * @throws InvalidTransition when it is not a draft.
     */
    public function discard(): ReportId
    {
        if ($this->status !== ReportStatus::Draft) {
            throw InvalidTransition::from($this->status, 'deleted');
        }

        return $this->id;
    }

    /** @throws InvalidTransition when it is not a draft. */
    public function submit(DateTimeImmutable $now): self
    {
        if ($this->status !== ReportStatus::Draft) {
            throw InvalidTransition::from($this->status, 'submitted');
        }

        return $this->at(ReportStatus::Submitted, null, null, $now);
    }

    /** @throws InvalidTransition when it was never submitted, or was decided already. */
    public function approve(string $by, DateTimeImmutable $now): self
    {
        return $this->decide(ReportStatus::Approved, 'approved', $by, $now);
    }

    /** @throws InvalidTransition when it was never submitted, or was decided already. */
    public function reject(string $by, DateTimeImmutable $now): self
    {
        return $this->decide(ReportStatus::Rejected, 'rejected', $by, $now);
    }

    public function belongsTo(string $subject): bool
    {
        return $this->employee === $subject;
    }

    private function decide(ReportStatus $status, string $action, string $by, DateTimeImmutable $now): self
    {
        if ($this->status !== ReportStatus::Submitted) {
            throw InvalidTransition::from($this->status, $action);
        }

        return $this->at($status, $by, $now, $now);
    }

    private function at(ReportStatus $status, ?string $by, ?DateTimeImmutable $decidedAt, DateTimeImmutable $now): self
    {
        return new self(
            $this->id,
            $this->employee,
            $this->title,
            $this->amount,
            $status,
            $this->filedAt,
            $now,
            $by,
            $decidedAt,
        );
    }

    private static function checked(string $title): string
    {
        $title = trim($title);
        if ($title === '' || mb_strlen($title) > self::TITLE_LIMIT) {
            throw new InvalidValue('A title is 1 to ' . self::TITLE_LIMIT . ' characters.');
        }

        return $title;
    }
}
