<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Adapter\Primary\Http\Middleware;

use Acme\Expenses\Adapter\Primary\Http\Shared\Responder;
use Fig\Http\Message\StatusCodeInterface;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

use function bin2hex;
use function random_bytes;

/**
 * An uncaught error is logged under a 12-character reference sent in `X-Error-Reference`; the caller gets a bare 500
 * that describes nothing, in every environment.
 */
final readonly class ProblemErrors implements MiddlewareInterface
{
    public function __construct(private Responder $responder, private LoggerInterface $logger)
    {
    }

    #[Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            return $handler->handle($request);
        } catch (Throwable $error) {
            $reference = bin2hex(random_bytes(6));
            $this->logger->error('Unhandled error.', ['reference' => $reference, 'exception' => $error]);

            return $this->responder->problem(
                StatusCodeInterface::STATUS_INTERNAL_SERVER_ERROR,
                'Internal Server Error',
                ['X-Error-Reference' => $reference],
            );
        }
    }
}
