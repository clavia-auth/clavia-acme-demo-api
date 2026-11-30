<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Adapter\Secondary\Clavia;

use Acme\Expenses\Application\Port\People;
use Override;

/** {@see People} where the API has no client of its own to ask Clavia with: everybody is shown by id. */
final readonly class NamelessPeople implements People
{
    #[Override]
    public function namesOf(array $subjects): array
    {
        return [];
    }
}
