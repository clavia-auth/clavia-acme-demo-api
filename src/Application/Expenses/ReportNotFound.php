<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Expenses;

use RuntimeException;

/**
 * No report with that identifier — or none this caller may know about: a report they may not read is reported
 * missing rather than forbidden, so the API never confirms that somebody else's report exists.
 */
final class ReportNotFound extends RuntimeException
{
    public static function here(): self
    {
        return new self('No such report.');
    }
}
