<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Test\Unit\Domain\Expenses;

use Acme\Expenses\Domain\Expenses\ReportId;
use Acme\Expenses\Domain\Shared\InvalidValue;
use Acme\Expenses\Test\Support\Fake\SeededRandom;
use PHPUnit\Framework\TestCase;

use function preg_match;

final class ReportIdTest extends TestCase
{
    public function testAGeneratedIdentifierIsAVersionFourUuid(): void
    {
        $id = ReportId::generate(new SeededRandom());

        self::assertSame(1, preg_match('/^[0-9a-f-]{36}$/D', $id->value));
        self::assertTrue($id->equals(ReportId::fromString($id->value)));
    }

    public function testItIsReadBackWhateverTheCase(): void
    {
        $id = ReportId::fromString('9F4A61D7-5976-48E8-AED7-043494A797B8');

        self::assertSame('9f4a61d7-5976-48e8-aed7-043494a797b8', $id->value);
    }

    public function testAnythingElseIsNoIdentifier(): void
    {
        $this->expectException(InvalidValue::class);

        ReportId::fromString('report-1');
    }
}
