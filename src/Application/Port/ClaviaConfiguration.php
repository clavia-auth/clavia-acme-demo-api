<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Port;

use Acme\Expenses\Application\Provisioning\ApiBlueprint;
use Acme\Expenses\Application\Provisioning\AuthorizationBlueprint;
use Acme\Expenses\Application\Provisioning\ClientBlueprint;
use Acme\Expenses\Application\Provisioning\Provisioned;
use Acme\Expenses\Application\Provisioning\RoleBlueprint;
use Acme\Expenses\Application\Provisioning\UserBlueprint;

/**
 * The configuration of the authorization server the demo runs against, in the demo's words. Each method makes the
 * thing, or brings an existing one (found by its identifier or name) to the blueprint's state: running twice changes
 * nothing the second time.
 */
interface ClaviaConfiguration
{
    public function ensureApi(ApiBlueprint $api): Provisioned;

    /** @param string $apiId the id Clavia gave the API, from {@see self::ensureApi()} */
    public function ensureRole(RoleBlueprint $role, string $apiId): Provisioned;

    /** @param bool $rotateSecret give an existing client a new secret, returned once */
    public function ensureClient(ClientBlueprint $client, bool $rotateSecret): Provisioned;

    /**
     * Makes the person (found by address) with the demo password when missing, never changing the password of one that
     * exists, makes them hold exactly these roles, and records their team in the account's application metadata.
     *
     * @param list<string> $roleIds the ids Clavia gave the roles, from {@see self::ensureRole()}
     */
    public function ensureUser(UserBlueprint $user, array $roleIds): Provisioned;

    /**
     * Switches fine-grained authorization on for the API, with this model and the clients that may ask about it.
     * The first time, the API is given a store of its own; a model that differs becomes a new version, and the
     * relationships already written stay.
     *
     * @param string $apiId the id Clavia gave the API, from {@see self::ensureApi()}
     * @param list<string> $clientIds the clients that speak for it
     */
    public function ensureAuthorization(
        string $apiId,
        AuthorizationBlueprint $authorization,
        array $clientIds,
    ): Provisioned;
}
