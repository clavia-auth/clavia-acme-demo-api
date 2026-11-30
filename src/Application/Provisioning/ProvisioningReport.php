<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Provisioning;

/** What a provisioning run did, in the order it did it. */
final readonly class ProvisioningReport
{
    /** @param list<Provisioned> $items */
    public function __construct(public array $items)
    {
    }

    /** @return list<Provisioned> the items that carry a secret to hand over */
    public function secrets(): array
    {
        $withSecret = [];
        foreach ($this->items as $item) {
            if ($item->secret !== null) {
                $withSecret[] = $item;
            }
        }

        return $withSecret;
    }
}
