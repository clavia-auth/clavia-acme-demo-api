<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Provisioning;

/**
 * A custom claim of the API: a name, and where Clavia works its value out from (`app_metadata.team`,
 * `profile.name`, `roles`…). Worked out from the account at every issuance, a refresh included.
 */
final readonly class ClaimBlueprint
{
    public function __construct(public string $name, public string $source)
    {
    }
}
