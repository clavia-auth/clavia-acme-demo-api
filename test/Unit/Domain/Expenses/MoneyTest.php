<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Test\Unit\Domain\Expenses;

use Acme\Expenses\Domain\Expenses\Money;
use Acme\Expenses\Domain\Shared\InvalidValue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testItIsMinorUnitsAndACurrency(): void
    {
        $money = Money::of(4200, 'EUR');

        self::assertSame(4200, $money->amount);
        self::assertSame('EUR', $money->currency);
        self::assertTrue($money->isAtLeast(4200));
        self::assertFalse($money->isAtLeast(4201));
    }

    /** @return iterable<string, array{int, string}> */
    public static function refused(): iterable
    {
        yield 'nothing' => [0, 'EUR'];
        yield 'a debt' => [-1, 'EUR'];
        yield 'more than the demo allows' => [Money::MOST + 1, 'EUR'];
        yield 'a currency in lower case' => [100, 'eur'];
        yield 'a currency of two letters' => [100, 'EU'];
    }

    #[DataProvider('refused')]
    public function testItRefusesWhatIsNotAnAmount(int $amount, string $currency): void
    {
        $this->expectException(InvalidValue::class);

        Money::of($amount, $currency);
    }
}
