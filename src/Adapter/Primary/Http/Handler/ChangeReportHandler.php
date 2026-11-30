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
use Acme\Expenses\Adapter\Primary\Http\Shared\JsonBody;
use Acme\Expenses\Adapter\Primary\Http\Shared\PathReportId;
use Acme\Expenses\Adapter\Primary\Http\Shared\ReportDocument;
use Acme\Expenses\Adapter\Primary\Http\Shared\Responder;
use Acme\Expenses\Application\Expenses\ChangeReport;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/** `PUT /v1/reports/{id}`: change a draft of one's own. */
final readonly class ChangeReportHandler implements RequestHandlerInterface
{
    public function __construct(
        private ChangeReport $change,
        private Responder $responder,
        private ReportDocument $documents,
    ) {
    }

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $body = JsonBody::of($request);
        $report = ($this->change)(
            RequestCaller::of($request),
            PathReportId::of($request),
            $body->text('title'),
            $body->integer('amount'),
            $body->text('currency'),
        );

        return $this->responder->json($this->documents->of($report));
    }
}
