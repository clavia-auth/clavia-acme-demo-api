<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Test\Support\Fake;

use Acme\Expenses\Application\Port\ClaviaConfiguration;
use Acme\Expenses\Application\Provisioning\ApiBlueprint;
use Acme\Expenses\Application\Provisioning\AuthorizationBlueprint;
use Acme\Expenses\Application\Provisioning\ClientBlueprint;
use Acme\Expenses\Application\Provisioning\Outcome;
use Acme\Expenses\Application\Provisioning\Provision;
use Acme\Expenses\Application\Provisioning\Provisioned;
use Acme\Expenses\Application\Provisioning\Resource;
use Acme\Expenses\Application\Provisioning\RoleBlueprint;
use Acme\Expenses\Application\Provisioning\UserBlueprint;
use Override;

use function array_key_exists;
use function count;
use function sprintf;

/**
 * Clavia in memory: a thing exists once it has been made, so a second `ensure` is an update, and a client's secret
 * is handed out once, when it is made or rotated.
 */
final class FakeClaviaConfiguration implements ClaviaConfiguration
{
    /** @var list<string> what was asked, in order, as "kind name" */
    public array $calls = [];

    /** @var array<string, string> the id of each thing made, by "kind name" */
    private array $made = [];

    /** @var array<string, string> the API id each role was given its permissions on */
    public array $roleApis = [];

    #[Override]
    public function ensureApi(ApiBlueprint $api): Provisioned
    {
        return $this->ensure(Resource::Api, $api->name, null);
    }

    #[Override]
    public function ensureRole(RoleBlueprint $role, string $apiId): Provisioned
    {
        $this->roleApis[$role->name] = $apiId;

        return $this->ensure(Resource::Role, $role->name, null);
    }

    #[Override]
    public function ensureClient(ClientBlueprint $client, bool $rotateSecret): Provisioned
    {
        return $this->ensure(Resource::Client, $client->name, $rotateSecret);
    }

    /** @var array<string, list<string>> the role ids each person was made to hold, by address */
    public array $userRoles = [];

    #[Override]
    public function ensureUser(UserBlueprint $user, array $roleIds): Provisioned
    {
        $this->userRoles[$user->email] = $roleIds;

        return $this->ensure(Resource::User, $user->email, null);
    }

    /** @var list<string> the clients named as speaking for the API, if authorization was switched on */
    public array $speakers = [];

    /** Set to refuse authorization, as a Clavia that names no OpenFGA does. */
    public bool $hasAnEngine = true;

    #[Override]
    public function ensureAuthorization(
        string $apiId,
        AuthorizationBlueprint $authorization,
        array $clientIds,
    ): Provisioned {
        if (!$this->hasAnEngine) {
            return new Provisioned(Resource::Authorization, Provision::NO_ENGINE, $apiId, Outcome::Skipped);
        }
        $this->speakers = $clientIds;
        $this->calls[] = Resource::Authorization->value . ' ' . Provision::MODEL;

        return new Provisioned(Resource::Authorization, Provision::MODEL, $apiId, Outcome::Updated);
    }

    private function ensure(Resource $resource, string $name, ?bool $rotate): Provisioned
    {
        $key = $resource->value . ' ' . $name;
        $this->calls[] = $key;
        $isClient = $rotate !== null;
        if (array_key_exists($key, $this->made)) {
            $secret = $rotate === true ? 'rotated-secret' : null;

            return new Provisioned($resource, $name, $this->made[$key], Outcome::Updated, $secret);
        }
        $this->made[$key] = sprintf('%s_%d', $resource->value, count($this->made) + 1);

        return new Provisioned($resource, $name, $this->made[$key], Outcome::Created, $isClient ? 'new-secret' : null);
    }
}
