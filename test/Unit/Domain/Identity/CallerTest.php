<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Test\Unit\Domain\Identity;

use Acme\Expenses\Domain\Identity\Caller;
use Acme\Expenses\Domain\Identity\CallerKind;
use Acme\Expenses\Domain\Shared\InvalidValue;
use PHPUnit\Framework\TestCase;

final class CallerTest extends TestCase
{
    public function testAPersonIsACallerWithTheScopesOfTheirToken(): void
    {
        $caller = Caller::person('user-1', ['read:expenses', 'write:expenses'], 'urn:mfa');

        self::assertSame(CallerKind::Person, $caller->kind);
        self::assertSame('user-1', $caller->subject);
        self::assertSame('urn:mfa', $caller->assurance);
        self::assertTrue($caller->holds('read:expenses'));
        self::assertFalse($caller->holds('approve:expenses'));
    }

    public function testAnApplicationActsAsItselfWithoutALevel(): void
    {
        $caller = Caller::application('acme-sync', ['export:expenses']);

        self::assertSame(CallerKind::Application, $caller->kind);
        self::assertNull($caller->assurance);
    }

    public function testACallerNeedsASubject(): void
    {
        $this->expectException(InvalidValue::class);

        Caller::person('', [], null);
    }

    public function testScopesAreAListWithoutRepeats(): void
    {
        $this->expectException(InvalidValue::class);

        Caller::person('user-1', ['read:expenses', 'read:expenses'], null);
    }
}
