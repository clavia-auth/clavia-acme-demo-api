<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Configuration;

use RuntimeException;

use function sprintf;

/** The environment does not describe a usable configuration; the message names the variable, never its value. */
final class InvalidSettings extends RuntimeException
{
    public static function missing(string $name): self
    {
        return new self(sprintf('%s is not set: see docs/configuration.md.', $name));
    }

    public static function because(string $name, string $reason): self
    {
        return new self(sprintf('%s %s.', $name, $reason));
    }
}
