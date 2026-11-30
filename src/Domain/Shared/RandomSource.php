<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Domain\Shared;

/** Randomness, as a port: the domain never calls `random_bytes()`, so a test can make an identifier it knows. */
interface RandomSource
{
    /** @param positive-int $length */
    public function bytes(int $length): string;
}
