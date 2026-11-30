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

use function preg_match;

/**
 * An amount of money, in the currency's minor unit (cents): integers only, because a report that rounds is a
 * report nobody trusts.
 */
final readonly class Money
{
    /** A hundred thousand euros: past this the demo is being tested, not used. */
    public const int MOST = 10_000_000;

    private function __construct(public int $amount, public string $currency)
    {
    }

    public static function of(int $amount, string $currency): self
    {
        if ($amount < 1 || $amount > self::MOST) {
            throw new InvalidValue('An amount is from 1 to ' . self::MOST . ' minor units.');
        }
        if (preg_match('/^[A-Z]{3}$/D', $currency) !== 1) {
            throw new InvalidValue('A currency is three capital letters (ISO 4217).');
        }

        return new self($amount, $currency);
    }

    public function isAtLeast(int $amount): bool
    {
        return $this->amount >= $amount;
    }
}
