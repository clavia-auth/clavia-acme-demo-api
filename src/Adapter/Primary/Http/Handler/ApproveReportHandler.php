<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Adapter\Primary\Http\Handler;

use Override;

/** `POST /v1/reports/{id}/approve`: approve a submitted report somebody else filed. */
final readonly class ApproveReportHandler extends DecideReportHandler
{
    #[Override]
    protected function approves(): bool
    {
        return true;
    }
}
