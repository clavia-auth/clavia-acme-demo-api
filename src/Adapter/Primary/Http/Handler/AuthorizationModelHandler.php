<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Adapter\Primary\Http\Handler;

use Acme\Expenses\Adapter\Primary\Http\Shared\Responder;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * `GET /v1/authorization-model`: the authorization model this API asks its questions of, as people read it
 * (`resources/authorization/acme.fga`, OpenFGA's DSL). Public, as the model is: it says what a relationship
 * allows, and names nobody. The application's model explorer reads it, so it never holds a copy that drifts.
 *
 * It is the file this API ships, which is the model `acme:provision` put in force when it last ran: what is in
 * force at Clavia is never read back from here.
 */
final readonly class AuthorizationModelHandler implements RequestHandlerInterface
{
    /** OpenFGA's DSL has no registered media type: it is text, in UTF-8. */
    public const string MEDIA_TYPE = 'text/plain; charset=utf-8';

    public function __construct(private string $model, private Responder $responder)
    {
    }

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return $this->responder->text($this->model, self::MEDIA_TYPE);
    }
}
