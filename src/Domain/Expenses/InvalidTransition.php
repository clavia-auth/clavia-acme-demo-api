<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Domain\Expenses;

use RuntimeException;

use function sprintf;

/** What a report cannot do from where it stands: submitting one twice, deciding one still being written. */
final class InvalidTransition extends RuntimeException
{
    public static function from(ReportStatus $status, string $action): self
    {
        return new self(sprintf('A %s report cannot be %s.', $status->value, $action));
    }
}
