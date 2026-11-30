<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Adapter\Secondary\Storage;

use Acme\Expenses\Domain\Expenses\ExpenseReport;
use Acme\Expenses\Domain\Expenses\ExpenseReportRepository;
use Acme\Expenses\Domain\Expenses\Money;
use Acme\Expenses\Domain\Expenses\ReportId;
use Acme\Expenses\Domain\Expenses\ReportStatus;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Override;
use Redis;
use RuntimeException;
use UnexpectedValueException;

use function is_array;
use function is_int;
use function is_string;
use function json_decode;
use function json_encode;
use function sprintf;
use function usort;

use const JSON_THROW_ON_ERROR;

/**
 * The reports, in one Redis hash keyed by identifier.
 *
 * A demo's store, and it says so: every listing reads the whole hash and sorts in PHP, which is honest for the few
 * reports a demonstration makes and wrong for anything else. The port is what the application knows, so a real
 * deployment puts PostgreSQL behind it without touching a use case.
 */
final readonly class RedisExpenseReports implements ExpenseReportRepository
{
    private const string KEY = 'acme:reports';

    public function __construct(private Redis $redis)
    {
    }

    #[Override]
    public function save(ExpenseReport $report): void
    {
        $this->redis->hSet(self::KEY, $report->id->value, self::toJson($report));
    }

    #[Override]
    public function find(ReportId $id): ?ExpenseReport
    {
        /** @var mixed $stored */
        $stored = $this->redis->hGet(self::KEY, $id->value);

        return is_string($stored) ? self::fromJson($stored) : null;
    }

    #[Override]
    public function delete(ReportId $id): void
    {
        $this->redis->hDel(self::KEY, $id->value);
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
        /** @var mixed $stored */
        $stored = $this->redis->hGetAll(self::KEY);
        if (!is_array($stored)) {
            return [];
        }

        $reports = [];
        /** @var mixed $value */
        foreach ($stored as $value) {
            if (is_string($value)) {
                $reports[] = self::fromJson($value);
            }
        }
        usort($reports, static fn (ExpenseReport $a, ExpenseReport $b): int => $b->filedAt <=> $a->filedAt);

        return $reports;
    }

    private static function toJson(ExpenseReport $report): string
    {
        return json_encode([
            'id' => $report->id->value,
            'employee' => $report->employee,
            'title' => $report->title,
            'amount' => $report->amount->amount,
            'currency' => $report->amount->currency,
            'status' => $report->status->value,
            'filed_at' => $report->filedAt->format(DateTimeInterface::RFC3339_EXTENDED),
            'updated_at' => $report->updatedAt->format(DateTimeInterface::RFC3339_EXTENDED),
            'decided_by' => $report->decidedBy,
            'decided_at' => $report->decidedAt?->format(DateTimeInterface::RFC3339_EXTENDED),
        ], JSON_THROW_ON_ERROR);
    }

    private static function fromJson(string $json): ExpenseReport
    {
        /** @var mixed $data */
        $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new UnexpectedValueException('A stored report is a JSON object.');
        }

        /** @var array<array-key, mixed> $data */
        $status = ReportStatus::tryFrom(self::text($data, 'status'))
            ?? throw new UnexpectedValueException('A stored report has a status this version knows.');
        $amount = $data['amount'] ?? null;
        if (!is_int($amount)) {
            throw new UnexpectedValueException('A stored report has a whole amount.');
        }
        /** @var mixed $decidedBy */
        $decidedBy = $data['decided_by'] ?? null;
        /** @var mixed $decidedAt */
        $decidedAt = $data['decided_at'] ?? null;

        return ExpenseReport::asStored(
            ReportId::fromString(self::text($data, 'id')),
            self::text($data, 'employee'),
            self::text($data, 'title'),
            Money::of($amount, self::text($data, 'currency')),
            $status,
            self::instant(self::text($data, 'filed_at')),
            self::instant(self::text($data, 'updated_at')),
            is_string($decidedBy) ? $decidedBy : null,
            is_string($decidedAt) ? self::instant($decidedAt) : null,
        );
    }

    /** @param array<array-key, mixed> $data */
    private static function text(array $data, string $key): string
    {
        /** @var mixed $value */
        $value = $data[$key] ?? null;

        return is_string($value)
            ? $value
            : throw new UnexpectedValueException(sprintf('A stored report has a "%s".', $key));
    }

    private static function instant(string $value): DateTimeImmutable
    {
        $instant = DateTimeImmutable::createFromFormat(DateTimeInterface::RFC3339_EXTENDED, $value);

        return $instant === false
            ? throw new RuntimeException('A stored report has instants this version can read.')
            : $instant->setTimezone(new DateTimeZone('UTC'));
    }
}
