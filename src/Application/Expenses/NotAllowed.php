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
 * The caller holds the scope but not the standing: somebody else's draft, or their own report to approve.
 *
 * A scope says what an application may ask for; this says what this caller may do with this report. In the
 * fine-grained slice the answer comes from OpenFGA instead, and this is where it arrives.
 */
final class NotAllowed extends RuntimeException
{
    public static function theReportIsNotTheirs(): self
    {
        return new self('The report belongs to somebody else.');
    }

    public static function nobodyDecidesTheirOwn(): self
    {
        return new self('A report is decided by somebody other than the person who filed it.');
    }

    /**
     * Deciding this report is not this caller's to do. The scope rules know one reason (their own report); the
     * relationships know several — their own, another team's, an amount below what their role may approve — and
     * say none of them, because a refusal that explains itself tells a caller what to try next.
     */
    public static function theReportIsNotTheirsToDecide(): self
    {
        return new self('Deciding this report is not yours to do.');
    }

    public static function onlyAPersonFilesReports(): self
    {
        return new self('An application acting as itself files no report: a report belongs to an employee.');
    }
}
