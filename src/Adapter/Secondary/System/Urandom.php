<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Adapter\Secondary\System;

use Acme\Expenses\Domain\Shared\RandomSource;
use Override;

use function random_bytes;

/** The platform's cryptographic randomness, the one place the application's identifiers come from. */
final readonly class Urandom implements RandomSource
{
    #[Override]
    public function bytes(int $length): string
    {
        return random_bytes($length);
    }
}
