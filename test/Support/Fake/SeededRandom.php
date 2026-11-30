<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Test\Support\Fake;

use Acme\Expenses\Domain\Shared\RandomSource;
use Override;

use function chr;

/** Bytes a test can predict: the same seed gives the same identifiers, so an expectation can name one. */
final class SeededRandom implements RandomSource
{
    private int $seed;

    public function __construct(int $seed = 1)
    {
        $this->seed = $seed;
    }

    #[Override]
    public function bytes(int $length): string
    {
        $bytes = '';
        for ($i = 0; $i < $length; $i++) {
            // A linear congruential generator: predictable on purpose, and never used outside the tests.
            $this->seed = ($this->seed * 1103515245 + 12345) % 2147483648;
            $bytes .= chr($this->seed % 256);
        }

        return $bytes;
    }
}
