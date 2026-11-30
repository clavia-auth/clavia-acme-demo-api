<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Test\Support\Fake;

use Acme\Expenses\Application\Authorization\Relationships;
use Acme\Expenses\Application\Expenses\NoDecision;
use Override;

/** An Authorization API that answers nothing, as one this client holds no grant on does. */
final class RefusingRelationships implements Relationships
{
    #[Override]
    public function write(array $relationships): void
    {
        throw NoDecision::fromTheEngine();
    }

    #[Override]
    public function forget(string $resourceType, string $resourceId): void
    {
        throw NoDecision::fromTheEngine();
    }

    #[Override]
    public function of(string $resourceType, string $resourceId): array
    {
        throw NoDecision::fromTheEngine();
    }
}
