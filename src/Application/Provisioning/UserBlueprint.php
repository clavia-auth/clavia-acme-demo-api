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
 * A person of the demo's cast, with the roles they hold. The password is a fixed, public development value (the demo
 * runs on a laptop): it is sent when the account is made and never touched again.
 */
final readonly class UserBlueprint
{
    /** @param list<string> $roles the names of the roles the person holds, and no others */
    public function __construct(
        public string $email,
        public string $givenName,
        public string $familyName,
        public array $roles,
    ) {
    }

    public function name(): string
    {
        return $this->givenName . ' ' . $this->familyName;
    }
}
