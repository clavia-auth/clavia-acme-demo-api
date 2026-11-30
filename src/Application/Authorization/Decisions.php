<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Authorization;

use Acme\Expenses\Application\Expenses\NoDecision;

/**
 * Who may do what, asked of Clavia and answered by OpenFGA from the relationships this API wrote.
 *
 * Only `true` is a yes. There is no third answer: anything that is not a decision — Clavia unreachable, OpenFGA
 * too slow, a question the model cannot be asked — is {@see NoDecision}, and the API refuses what it was handling.
 */
interface Decisions
{
    /**
     * @param array<string, mixed> $context what the model's conditions read, beside the facts Clavia adds
     * @throws NoDecision when there is no answer.
     */
    public function allows(string $subject, string $action, string $type, string $id, array $context = []): bool;

    /**
     * Which resources of this type the subject may take this action on, by identifier.
     *
     * @return list<string>
     * @throws NoDecision when there is no answer.
     */
    public function resources(string $subject, string $action, string $type): array;
}
