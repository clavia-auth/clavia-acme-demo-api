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
use Acme\Expenses\Domain\Expenses\ReportId;
use Acme\Expenses\Domain\Identity\Caller;

/** One report, if this caller may see it. The `read:expenses` scope is the route's. */
final readonly class ReadReport
{
    public function __construct(private Visibility $visible)
    {
    }

    /** @throws ReportNotFound when there is none, or it is not this caller's to see. */
    public function __invoke(Caller $caller, ReportId $id): ExpenseReport
    {
        return $this->visible->one($caller, $id);
    }
}
