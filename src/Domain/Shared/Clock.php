<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Domain\Shared;

use DateTimeImmutable;

/** Now, as a port: the domain never calls `new DateTimeImmutable()`, so a test can hold time still. */
interface Clock
{
    public function now(): DateTimeImmutable;
}
