<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Identity;

use Acme\Expenses\Domain\Identity\CallerKind;

/** What `GET /v1/me` answers: who the token acts for, never the token. */
final readonly class Me
{
    /** @param list<string> $scopes */
    public function __construct(
        public CallerKind $kind,
        public string $subject,
        public array $scopes,
        public ?string $assurance,
    ) {
    }
}
