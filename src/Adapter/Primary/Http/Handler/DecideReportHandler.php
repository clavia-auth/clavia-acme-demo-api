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
use Acme\Expenses\Adapter\Primary\Http\Shared\ReportDocument;
use Acme\Expenses\Adapter\Primary\Http\Shared\Responder;
use Acme\Expenses\Application\Expenses\DecideReport;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Approving and rejecting are one decision with two answers, so they are one handler: the subclass says which,
 * and the route names it. Both need `approve:expenses`, which the guard checks before either runs.
 */
abstract readonly class DecideReportHandler implements RequestHandlerInterface
{
    public function __construct(
        private DecideReport $decide,
        private Responder $responder,
        private ReportDocument $documents,
    ) {
    }

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $report = ($this->decide)(
            RequestCaller::of($request),
            PathReportId::of($request),
            $this->approves(),
        );

        return $this->responder->json($this->documents->of($report));
    }

    /** True to approve the report, false to reject it. */
    abstract protected function approves(): bool;
}
