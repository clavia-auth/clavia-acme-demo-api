<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Adapter\Primary\Http\Shared;

use RuntimeException;

use function sprintf;

/** A request built wrong: not JSON, not an object, or a member missing or of the wrong kind (RFC 9110 §15.5.1). */
final class MalformedBody extends RuntimeException
{
    public static function notAJsonObject(): self
    {
        return new self('The body is a JSON object.');
    }

    /** The member is named, never the value sent. */
    public static function member(string $name, string $expected): self
    {
        return new self(sprintf('The member "%s" is %s.', $name, $expected));
    }
}
