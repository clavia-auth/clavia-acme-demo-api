<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Domain\Identity;

/** Who a token acts for: a person who signed in, or an application acting as itself (client credentials). */
enum CallerKind: string
{
    case Person = 'person';
    case Application = 'application';
}
