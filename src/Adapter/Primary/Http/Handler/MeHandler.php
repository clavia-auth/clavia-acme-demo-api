<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Adapter\Primary\Http\Handler;

use Acme\Expenses\Adapter\Primary\Http\Auth\CallerFromAccessToken;
use Acme\Expenses\Adapter\Primary\Http\Shared\Responder;
use Acme\Expenses\Application\Identity\ReadMe;
use Clavia\Sdk\Api\AccessToken;
use LogicException;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/** `GET /v1/me`: who the access token acts for, never the token. */
final readonly class MeHandler implements RequestHandlerInterface
{
    public function __construct(private ReadMe $readMe, private Responder $responder)
    {
    }

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $token = $request->getAttribute(AccessToken::class);
        if (!$token instanceof AccessToken) {
            throw new LogicException('The access token guard runs before this handler.');
        }

        $me = ($this->readMe)(CallerFromAccessToken::of($token));

        return $this->responder->json([
            'kind' => $me->kind->value,
            'subject' => $me->subject,
            'scopes' => $me->scopes,
            'assurance' => $me->assurance,
        ]);
    }
}
