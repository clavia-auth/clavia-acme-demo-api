<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Test\Unit\Application\Identity;

use Acme\Expenses\Application\Identity\ReadMe;
use Acme\Expenses\Domain\Identity\Caller;
use Acme\Expenses\Domain\Identity\CallerKind;
use PHPUnit\Framework\TestCase;

final class ReadMeTest extends TestCase
{
    public function testItDescribesTheCaller(): void
    {
        $me = (new ReadMe())(Caller::person('user-1', ['read:expenses'], null));

        self::assertSame(CallerKind::Person, $me->kind);
        self::assertSame('user-1', $me->subject);
        self::assertSame(['read:expenses'], $me->scopes);
        self::assertNull($me->assurance);
    }
}
