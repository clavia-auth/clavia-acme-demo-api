<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Provisioning;

/** A resource server (an API) as the demo wants it at Clavia. */
final readonly class ApiBlueprint
{
    /**
     * @param list<PermissionBlueprint> $permissions
     * @param 'jwt'|'opaque' $accessTokenFormat
     * @param list<ClaimBlueprint> $claims
     */
    public function __construct(
        public string $identifier,
        public string $name,
        public array $permissions,
        /** Whether a person holds a permission only through a role (Clavia's `enforce_policies`). */
        public bool $enforceRoles,
        /** `opaque` (introspected, revocable at once) or `jwt` (verified locally, valid until it expires). */
        public string $accessTokenFormat,
        /** The custom claims Clavia adds to this API's tokens, and reports when they are introspected. */
        public array $claims = [],
    ) {
    }

    /** @return list<string> */
    public function permissionValues(): array
    {
        $values = [];
        foreach ($this->permissions as $permission) {
            $values[] = $permission->value;
        }

        return $values;
    }
}
