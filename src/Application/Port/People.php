<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Port;

/**
 * Who somebody is, by the `sub` Clavia issued them: the name a page can show beside an id it cannot read.
 *
 * A name is shown, never trusted: nothing decides on it, and a person nobody can name (gone from Clavia, an
 * application acting as itself, a directory that does not answer) is simply left out. It never throws.
 */
interface People
{
    /**
     * @param list<string> $subjects
     * @return array<string, string> the name of each subject that has one, by subject
     */
    public function namesOf(array $subjects): array;
}
