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
use Acme\Expenses\Adapter\Primary\Http\Shared\ReportDocument;
use Acme\Expenses\Adapter\Primary\Http\Shared\Responder;
use Acme\Expenses\Application\Expenses\FileReport;
use Fig\Http\Message\StatusCodeInterface;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/** `POST /v1/reports`: file a draft of one's own. */
final readonly class FileReportHandler implements RequestHandlerInterface
{
    public function __construct(
        private FileReport $file,
        private Responder $responder,
        private ReportDocument $documents,
    ) {
    }

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $body = JsonBody::of($request);
        $report = ($this->file)(
            RequestCaller::of($request),
            $body->text('title'),
            $body->integer('amount'),
            $body->text('currency'),
        );

        return $this->responder->json(
            $this->documents->of($report),
            StatusCodeInterface::STATUS_CREATED,
        )->withHeader('Location', '/v1/reports/' . $report->id->value);
    }
}
