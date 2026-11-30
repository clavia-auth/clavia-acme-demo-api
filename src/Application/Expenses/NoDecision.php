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
 * Nobody could say whether this was allowed: Clavia could not be reached, or it could not reach OpenFGA.
 *
 * It is never an answer. The API refuses the request it was handling (503) and the caller tries again later, as
 * Clavia's own guide says to: a decision engine that cannot answer must not be read as a yes, and must not be
 * fallen back on either.
 */
final class NoDecision extends RuntimeException
{
    public static function fromTheEngine(): self
    {
        return new self('The decision could not be made now; nothing was changed. Try again later.');
    }
}
