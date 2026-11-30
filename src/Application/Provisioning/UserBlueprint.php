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
 * A person of the demo's cast: the roles they hold, and the team they belong to.
 *
 * The team is written twice over, on purpose, because the demo is about the difference: into the account's
 * `app_metadata`, from where Clavia puts it in the API's access tokens as a `team` claim, and into the
 * authorization model as `team:<name>#member`, from where OpenFGA works out whose reports a manager may decide.
 * The password is a fixed, public development value: the demo runs on a laptop.
 */
final readonly class UserBlueprint
{
    /**
     * @param list<string> $roles the names of the roles the person holds, and no others
     * @param string|null $team the team they belong to, or null for somebody the demo places nowhere
     * @param bool $managesTheTeam whether they manage it, and so decide its reports
     */
    public function __construct(
        public string $email,
        public string $givenName,
        public string $familyName,
        public array $roles,
        public ?string $team = null,
        public bool $managesTheTeam = false,
    ) {
    }

    public function name(): string
    {
        return $this->givenName . ' ' . $this->familyName;
    }
}
