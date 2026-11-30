<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Test\Support\Fake;

use Acme\Expenses\Application\Authorization\Decisions;
use Acme\Expenses\Application\Expenses\NoDecision;
use Override;

use function in_array;
use function str_starts_with;
use function strlen;
use function substr;

/** Decisions a test states: what is allowed, by "subject action type:id", and everything else denied. */
final class FakeDecisions implements Decisions
{
    /** @var list<string> */
    private array $allowed = [];

    /** @var list<array<string, mixed>> what was asked, in order */
    public array $asked = [];

    /** Set to answer nothing, as a decision engine that cannot be reached does. */
    public bool $down = false;

    public function allow(string $subject, string $action, string $type, string $id): void
    {
        $this->allowed[] = $subject . ' ' . $action . ' ' . $type . ':' . $id;
    }

    #[Override]
    public function allows(string $subject, string $action, string $type, string $id, array $context = []): bool
    {
        if ($this->down) {
            throw NoDecision::fromTheEngine();
        }
        $this->asked[] = [
            'subject' => $subject,
            'action' => $action,
            'resource' => $type . ':' . $id,
            'context' => $context,
        ];

        return in_array($subject . ' ' . $action . ' ' . $type . ':' . $id, $this->allowed, true);
    }

    #[Override]
    public function resources(string $subject, string $action, string $type): array
    {
        if ($this->down) {
            throw NoDecision::fromTheEngine();
        }
        $found = [];
        foreach ($this->allowed as $entry) {
            $prefix = $subject . ' ' . $action . ' ' . $type . ':';
            if (str_starts_with($entry, $prefix)) {
                $found[] = substr($entry, strlen($prefix));
            }
        }

        return $found;
    }
}
