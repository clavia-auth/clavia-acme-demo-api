<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Identity;

use Acme\Expenses\Domain\Identity\Caller;

/**
 * Who is calling. The walking skeleton's one use case: later slices join the caller to the employee the API knows
 * (department, manager) so a decision can be made about them.
 */
final readonly class ReadMe
{
    public function __invoke(Caller $caller): Me
    {
        return new Me($caller->kind, $caller->subject, $caller->scopes, $caller->assurance);
    }
}
