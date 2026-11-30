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
use Acme\Expenses\Application\Expenses\SubmitReport;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/** `POST /v1/reports/{id}/submit`: hand one's own draft over for a decision. */
final readonly class SubmitReportHandler implements RequestHandlerInterface
{
    public function __construct(
        private SubmitReport $submit,
        private Responder $responder,
        private ReportDocument $documents,
    ) {
    }

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $report = ($this->submit)(RequestCaller::of($request), PathReportId::of($request));

        return $this->responder->json($this->documents->of($report));
    }
}
