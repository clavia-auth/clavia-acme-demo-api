<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Adapter\Secondary\Clavia;

use Acme\Expenses\Application\Port\ClaviaConfiguration;
use Acme\Expenses\Application\Provisioning\AcmeBlueprint;
use Acme\Expenses\Application\Provisioning\ApiBlueprint;
use Acme\Expenses\Application\Provisioning\AuthorizationBlueprint;
use Acme\Expenses\Application\Provisioning\ClientBlueprint;
use Acme\Expenses\Application\Provisioning\ClientKind;
use Acme\Expenses\Application\Provisioning\Outcome;
use Acme\Expenses\Application\Provisioning\Provision;
use Acme\Expenses\Application\Provisioning\Provisioned;
use Acme\Expenses\Application\Provisioning\Resource;
use Acme\Expenses\Application\Provisioning\RoleBlueprint;
use Acme\Expenses\Application\Provisioning\UserBlueprint;
use Clavia\Sdk\Management\ManagementClient;
use Clavia\Sdk\Management\ManagementError;
use Fig\Http\Message\StatusCodeInterface;
use Override;
use stdClass;
use UnexpectedValueException;

use function is_array;
use function is_string;
use function sprintf;

/**
 * {@see ClaviaConfiguration} through Clavia's Management API, on the SDK's client. Each `ensure` looks the thing up
 * by its identifier or name (the lists are searched literally, then matched exactly), makes it when it is missing and
 * otherwise sends the blueprint's whole state, so a second run changes nothing.
 */
final readonly class ManagementClaviaConfiguration implements ClaviaConfiguration
{
    private const int PER_PAGE = 100;

    public function __construct(private ManagementClient $management)
    {
    }

    #[Override]
    public function ensureApi(ApiBlueprint $api): Provisioned
    {
        $permissions = [];
        foreach ($api->permissions as $permission) {
            $permissions[] = ['value' => $permission->value, 'description' => $permission->description];
        }
        $claims = [];
        foreach ($api->claims as $claim) {
            $claims[] = ['name' => $claim->name, 'source' => $claim->source];
        }
        $state = [
            'name' => $api->name,
            'permissions' => $permissions,
            'enforce_policies' => $api->enforceRoles,
            'access_token_format' => $api->accessTokenFormat,
            'claims' => $claims,
        ];

        $servers = $this->management->resourceServers();
        $existing = $this->find(
            $servers->list(['q' => $api->identifier, 'per_page' => self::PER_PAGE]),
            'identifier',
            $api->identifier,
        );
        if ($existing === null) {
            // `claims` is the update's to set, so a new API is created and then brought to its whole state.
            $created = $servers->create([
                'identifier' => $api->identifier,
                'name' => $api->name,
                'permissions' => $permissions,
                'enforce_policies' => $api->enforceRoles,
                'access_token_format' => $api->accessTokenFormat,
            ]);
            $id = self::string($created, 'id');
            $servers->update($id, $state);

            return new Provisioned(Resource::Api, $api->name, $id, Outcome::Created);
        }
        $id = self::string($existing, 'id');
        $servers->update($id, $state);

        return new Provisioned(Resource::Api, $api->name, $id, Outcome::Updated);
    }

    #[Override]
    public function ensureRole(RoleBlueprint $role, string $apiId): Provisioned
    {
        $permissions = [];
        foreach ($role->permissions as $value) {
            $permissions[] = ['resource_server_id' => $apiId, 'value' => $value];
        }

        $roles = $this->management->roles();
        $existing = $this->find($roles->list(['q' => $role->name, 'per_page' => self::PER_PAGE]), 'name', $role->name);
        if ($existing === null) {
            $created = $roles->create([
                'name' => $role->name,
                'description' => $role->description,
                'permissions' => $permissions,
            ]);

            return new Provisioned(Resource::Role, $role->name, self::string($created, 'id'), Outcome::Created);
        }
        $id = self::string($existing, 'id');
        $roles->update($id, ['description' => $role->description, 'permissions' => $permissions]);

        return new Provisioned(Resource::Role, $role->name, $id, Outcome::Updated);
    }

    #[Override]
    public function ensureClient(ClientBlueprint $client, bool $rotateSecret): Provisioned
    {
        $state = match ($client->kind) {
            ClientKind::WebApplication => [
                'name' => $client->name,
                'token_endpoint_auth_method' => 'client_secret_basic',
                'grant_types' => ['authorization_code', 'refresh_token'],
                'response_types' => ['code'],
                'redirect_uris' => $client->redirectUris,
                'post_logout_redirect_uris' => $client->postLogoutRedirectUris,
                'backchannel_logout_uri' => $client->backChannelLogoutUri,
                'backchannel_logout_session_required' => $client->backChannelLogoutUri !== null,
            ],
            ClientKind::Machine => [
                'name' => $client->name,
                'token_endpoint_auth_method' => 'client_secret_basic',
                'grant_types' => ['client_credentials'],
            ],
        };

        $clients = $this->management->clients();
        $existing = $this->find(
            $clients->list(['q' => $client->name, 'per_page' => self::PER_PAGE]),
            'name',
            $client->name,
        );
        if ($existing === null) {
            $created = $clients->create($state + ['client_type' => 'confidential', 'is_first_party' => true]);

            return new Provisioned(
                Resource::Client,
                $client->name,
                self::string($created, 'client_id'),
                Outcome::Created,
                self::string($created, 'client_secret'),
            );
        }
        $id = self::string($existing, 'client_id');
        $clients->update($id, $state);
        $secret = $rotateSecret ? self::string($clients->rotateSecret($id), 'client_secret') : null;

        return new Provisioned(Resource::Client, $client->name, $id, Outcome::Updated, $secret);
    }

    #[Override]
    public function ensureUser(UserBlueprint $user, array $roleIds): Provisioned
    {
        $users = $this->management->users();
        $existing = $this->find(
            $users->list(['q' => $user->email, 'per_page' => self::PER_PAGE]),
            'email',
            $user->email,
        );
        if ($existing === null) {
            $created = $users->create([
                'email' => $user->email,
                'password' => AcmeBlueprint::DEMO_PASSWORD,
                'email_verified' => true,
                'name' => $user->name(),
                'given_name' => $user->givenName,
                'family_name' => $user->familyName,
            ]);
            $id = self::string($created, 'id');
            $outcome = Outcome::Created;
        } else {
            $id = self::string($existing, 'id');
            $outcome = Outcome::Updated;
        }
        // The team, in the application metadata only operators write, from where the API's `team` claim is worked
        // out. It is replaced whole, and needs update:users_app_metadata beside update:users. An empty one is
        // sent as an object, since PHP's empty array is a JSON array and the contract asks for `{}`.
        $metadata = $user->team === null ? new stdClass() : ['team' => $user->team];
        /** @psalm-suppress InvalidArgument an empty one is `{}`, which the client types as an array */
        $users->update($id, ['app_metadata' => $metadata]);
        // update:roles, not update:users: handing out roles is the authority this run is about.
        $users->setRoles($id, ['role_ids' => $roleIds]);

        return new Provisioned(Resource::User, $user->email, $id, $outcome);
    }

    #[Override]
    public function ensureAuthorization(
        string $apiId,
        AuthorizationBlueprint $authorization,
        array $clientIds,
    ): Provisioned {
        try {
            // The model is the file's, sent as the objects it was read as: its shape is Clavia's to check, and
            // it answers 422 with OpenFGA's own code when it is wrong, which beats a guess made here. The client
            // types the body as arrays all the way down, which the model deliberately is not.
            /** @psalm-suppress ArgumentTypeCoercion, InvalidArgument */
            $this->management->resourceServers()->putAuthorization($apiId, [
                'model' => $authorization->model,
                'clients' => $clientIds,
                'denial_reasons' => $authorization->denialReasons,
            ]);
        } catch (ManagementError $refusal) {
            // A Clavia that names no OpenFGA answers 409: there is nothing to switch on, and the API decides
            // from the scopes instead. Anything else is a fault worth stopping for.
            if ($refusal->status !== StatusCodeInterface::STATUS_CONFLICT) {
                throw $refusal;
            }

            return new Provisioned(Resource::Authorization, Provision::NO_ENGINE, $apiId, Outcome::Skipped);
        }

        return new Provisioned(Resource::Authorization, Provision::MODEL, $apiId, Outcome::Updated);
    }

    /**
     * @psalm-suppress MixedAssignment the answer is decoded JSON: each item is checked with is_array() just below
     * @param array<array-key, mixed> $page a list answer, `{items, total, page, per_page}`
     * @return array<array-key, mixed>|null the item whose `$key` is exactly `$value`
     */
    private function find(array $page, string $key, string $value): ?array
    {
        $items = $page['items'] ?? [];
        if (!is_array($items)) {
            return null;
        }
        foreach ($items as $item) {
            if (is_array($item) && ($item[$key] ?? null) === $value) {
                return $item;
            }
        }

        return null;
    }

    /**
     * @psalm-suppress MixedAssignment the answer is decoded JSON: the value is checked with is_string() just below
     * @param array<array-key, mixed> $data
     */
    private static function string(array $data, string $key): string
    {
        $value = $data[$key] ?? null;

        return is_string($value) && $value !== ''
            ? $value
            : throw new UnexpectedValueException(sprintf('Clavia\'s answer has no "%s".', $key));
    }
}
