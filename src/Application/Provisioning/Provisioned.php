<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Provisioning;

/** One thing provisioned. A client's secret is here once, when it was made or rotated, and nowhere else. */
final readonly class Provisioned
{
    public function __construct(
        public Resource $resource,
        public string $name,
        public string $id,
        public Outcome $outcome,
        public ?string $secret = null,
    ) {
    }

    public function __debugInfo(): array
    {
        return ['resource' => $this->resource, 'name' => $this->name, 'id' => $this->id, 'outcome' => $this->outcome];
    }
}
