<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Provisioning;

use Acme\Expenses\Application\Authorization\Relationship;
use Acme\Expenses\Application\Authorization\Relationships;
use Acme\Expenses\Application\Expenses\NoDecision;
use Acme\Expenses\Application\Port\ClaviaConfiguration;

/**
 * Brings Clavia to the blueprint: the API and its permissions first, then the roles that grant them, then the
 * clients, then the people and the roles they hold, and last fine-grained authorization — the model, and the
 * relationships that are true of the demo whoever files a report: which roles audit the company, who is in which
 * team, and who manages one.
 *
 * A report's own relationships are not written here but as it is filed. Nothing here knows how Clavia is reached.
 */
final readonly class Provision
{
    /** What the report calls the model, and what it calls a Clavia that has nowhere to keep one. */
    public const string MODEL = 'the model';
    public const string NO_ENGINE = 'the model (no engine)';

    /** …and what it calls the relationships that are true of the demo whoever files a report. */
    public const string RELATIONSHIPS = 'relationships';

    public function __construct(
        private ClaviaConfiguration $clavia,
        /** Null until the API's own client exists: the first run makes it, and the next one writes with it. */
        private ?Relationships $relationships = null,
    ) {
    }

    public function __invoke(Blueprint $blueprint, bool $rotateSecrets = false): ProvisioningReport
    {
        $api = $this->clavia->ensureApi($blueprint->api);
        $done = [$api];

        $roleIds = [];
        foreach ($blueprint->roles as $role) {
            $made = $this->clavia->ensureRole($role, $api->id);
            $roleIds[$role->name] = $made->id;
            $done[] = $made;
        }

        $speakers = [];
        foreach ($blueprint->clients as $client) {
            $made = $this->clavia->ensureClient($client, $rotateSecrets);
            if ($client->kind === ClientKind::Machine) {
                $speakers[] = $made->id;
            }
            $done[] = $made;
        }

        $userIds = [];
        foreach ($blueprint->users as $user) {
            $ids = [];
            foreach ($user->roles as $name) {
                $ids[] = $roleIds[$name];
            }
            $made = $this->clavia->ensureUser($user, $ids);
            $userIds[$user->email] = $made->id;
            $done[] = $made;
        }

        $authorization = $blueprint->authorization;
        if ($authorization !== null) {
            $model = $this->clavia->ensureAuthorization($api->id, $authorization, $speakers);
            $done[] = $model;
            // A Clavia that names no OpenFGA has nowhere to keep them, and says so by skipping the model.
            if ($model->outcome !== Outcome::Skipped) {
                $done[] = $this->records($blueprint, $roleIds, $userIds);
            }
        }

        return new ProvisioningReport($done);
    }

    /**
     * The relationships the demo is true of whatever happens next, written once: a second run writes only what is
     * missing, because a relationship written twice is one OpenFGA refuses.
     *
     * @param array<string, string> $roleIds
     * @param array<string, string> $userIds
     */
    private function records(Blueprint $blueprint, array $roleIds, array $userIds): Provisioned
    {
        if ($this->relationships === null) {
            return self::waiting('the API\'s own client is not configured yet');
        }

        $wanted = $this->company($roleIds);
        foreach ($blueprint->users as $user) {
            if ($user->team === null) {
                continue;
            }
            $id = $userIds[$user->email];
            $wanted[] = Relationship::of(AcmeBlueprint::TEAM, $user->team, 'member', 'user', $id);
            if ($user->managesTheTeam) {
                $wanted[] = Relationship::of(AcmeBlueprint::TEAM, $user->team, 'manager', 'user', $id);
            }
        }

        try {
            $written = $this->relationships->of(AcmeBlueprint::COMPANY, AcmeBlueprint::COMPANY_ID);
            foreach ($blueprint->teams() as $team) {
                foreach ($this->relationships->of(AcmeBlueprint::TEAM, $team) as $relationship) {
                    $written[] = $relationship;
                }
            }

            $missing = [];
            foreach ($wanted as $relationship) {
                foreach ($written as $already) {
                    if ($relationship->isSameAs($already)) {
                        continue 2;
                    }
                }
                $missing[] = $relationship;
            }
            $this->relationships->write($missing);
        } catch (NoDecision) {
            // The API's client speaks for the API only once it has been granted the Authorization API's scopes,
            // which is a shell's to give and this run's to wait for. The next run writes them.
            return self::waiting('the Authorization API gave no answer');
        }

        return new Provisioned(
            Resource::Authorization,
            self::RELATIONSHIPS,
            AcmeBlueprint::COMPANY_ID,
            $missing === [] ? Outcome::Updated : Outcome::Created,
        );
    }

    private static function waiting(string $because): Provisioned
    {
        return new Provisioned(
            Resource::Authorization,
            self::RELATIONSHIPS . ' (' . $because . ')',
            AcmeBlueprint::COMPANY_ID,
            Outcome::Skipped,
        );
    }

    /**
     * Who audits the company's reports, and who decides one: a role, and the amount it decides from. An
     * administrator decides any amount; finance from the threshold up; a manager decides their own team's, which
     * the team's relationships say and this does not.
     *
     * @param array<string, string> $roleIds
     * @return list<Relationship>
     */
    private function company(array $roleIds): array
    {
        $wanted = [];
        foreach (['finance' => AcmeBlueprint::FINANCE_THRESHOLD, 'admin' => 0] as $role => $threshold) {
            $id = $roleIds[$role] ?? null;
            if ($id === null) {
                continue;
            }
            $wanted[] = Relationship::of(
                AcmeBlueprint::COMPANY,
                AcmeBlueprint::COMPANY_ID,
                'auditor',
                'role',
                $id,
            )->ofEveryone('member');
            $wanted[] = Relationship::of(
                AcmeBlueprint::COMPANY,
                AcmeBlueprint::COMPANY_ID,
                'approver',
                'role',
                $id,
            )->ofEveryone('member')->under('large_amount', ['threshold' => $threshold]);
        }

        return $wanted;
    }
}
