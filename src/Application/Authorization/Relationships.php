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
 * Where this API's relationships are kept: Clavia, which keeps them in OpenFGA and never reads them back into its
 * own records. Writing them is the API's own job, as its resources change.
 */
interface Relationships
{
    /**
     * Write them, all of them or none.
     *
     * @param list<Relationship> $relationships at most a hundred
     * @throws NoDecision when they could not be written.
     */
    public function write(array $relationships): void;

    /**
     * Forget every relationship written on one resource, whatever it stands in: what was written about a report
     * has no business outliving the report. Nothing written about it is no error.
     *
     * @throws NoDecision when they could not be forgotten.
     */
    public function forget(string $resourceType, string $resourceId): void;

    /**
     * The relationships written on one resource, as written: nothing worked out through other relations.
     *
     * @return list<Relationship>
     * @throws NoDecision when they could not be read.
     */
    public function of(string $resourceType, string $resourceId): array;
}
