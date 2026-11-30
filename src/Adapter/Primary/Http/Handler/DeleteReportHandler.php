<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Adapter\Primary\Http\Handler;

use Acme\Expenses\Adapter\Primary\Http\Auth\RequestCaller;
use Acme\Expenses\Adapter\Primary\Http\Shared\PathReportId;
use Acme\Expenses\Adapter\Primary\Http\Shared\Responder;
use Acme\Expenses\Application\Expenses\DeleteReport;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/** `DELETE /v1/reports/{id}`: throw away a draft of one's own. A submitted report is a record, and stays (409). */
final readonly class DeleteReportHandler implements RequestHandlerInterface
{
    public function __construct(
        private DeleteReport $delete,
        private Responder $responder,
    ) {
    }

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        ($this->delete)(RequestCaller::of($request), PathReportId::of($request));

        return $this->responder->noContent();
    }
}
