<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Provisioning;

/** A client as the demo wants it at Clavia. */
final readonly class ClientBlueprint
{
    /**
     * @param list<string> $redirectUris
     * @param list<string> $postLogoutRedirectUris
     */
    public function __construct(
        public string $name,
        public ClientKind $kind,
        public array $redirectUris = [],
        public array $postLogoutRedirectUris = [],
        public ?string $backChannelLogoutUri = null,
    ) {
    }
}
