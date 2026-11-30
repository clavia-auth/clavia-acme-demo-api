<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Expenses;

use Acme\Expenses\Domain\Expenses\ExpenseReport;
use Acme\Expenses\Domain\Identity\Caller;

/** The reports this caller may see, newest first. The `read:expenses` scope is the route's. */
final readonly class ListReports
{
    public function __construct(private Visibility $visible)
    {
    }

    /** @return list<ExpenseReport> */
    public function __invoke(Caller $caller): array
    {
        return $this->visible->listFor($caller);
    }
}
