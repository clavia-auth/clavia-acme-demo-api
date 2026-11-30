<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Test\Support\Fake;

use Acme\Expenses\Application\Authorization\Relationship;
use Acme\Expenses\Application\Authorization\Relationships;
use Override;
use RuntimeException;

/** The relationships in memory, refusing one written twice as OpenFGA does. */
final class InMemoryRelationships implements Relationships
{
    /** @var list<Relationship> */
    public array $written = [];

    #[Override]
    public function write(array $relationships): void
    {
        foreach ($relationships as $relationship) {
            foreach ($this->written as $already) {
                if ($relationship->isSameAs($already)) {
                    throw new \RuntimeException('That relationship was written already.');
                }
            }
            $this->written[] = $relationship;
        }
    }

    #[Override]
    public function forget(string $resourceType, string $resourceId): void
    {
        $kept = [];
        foreach ($this->written as $relationship) {
            if ($relationship->resourceType !== $resourceType || $relationship->resourceId !== $resourceId) {
                $kept[] = $relationship;
            }
        }
        $this->written = $kept;
    }

    #[Override]
    public function of(string $resourceType, string $resourceId): array
    {
        $found = [];
        foreach ($this->written as $relationship) {
            if ($relationship->resourceType === $resourceType && $relationship->resourceId === $resourceId) {
                $found[] = $relationship;
            }
        }

        return $found;
    }
}
