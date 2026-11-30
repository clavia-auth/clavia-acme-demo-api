<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Adapter\Primary\Http\Middleware;

use Acme\Expenses\Adapter\Primary\Http\Shared\MalformedBody;
use Acme\Expenses\Adapter\Primary\Http\Shared\Responder;
use Acme\Expenses\Application\Expenses\NotAllowed;
use Acme\Expenses\Application\Expenses\ReportNotFound;
use Acme\Expenses\Domain\Expenses\InvalidTransition;
use Acme\Expenses\Domain\Shared\InvalidValue;
use Fig\Http\Message\StatusCodeInterface;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * The refusals the API expects, as RFC 9457 problem documents. Everything else is an error, and
 * {@see ProblemErrors} answers it with a bare 500.
 *
 * A request built wrong is 400 and a value the domain refuses is 422 (RFC 9110 §15.5.1); a report the caller may
 * not see is 404, never 403, so the API does not confirm that somebody else's report exists; a report that cannot
 * move from where it stands is 409. The title is the kind of refusal; it never repeats what was sent.
 */
final readonly class ExpectedRefusals implements MiddlewareInterface
{
    public function __construct(private Responder $responder)
    {
    }

    #[Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            return $handler->handle($request);
        } catch (MalformedBody $refusal) {
            return $this->responder->problem(StatusCodeInterface::STATUS_BAD_REQUEST, $refusal->getMessage());
        } catch (InvalidValue $refusal) {
            return $this->responder->problem(StatusCodeInterface::STATUS_UNPROCESSABLE_ENTITY, $refusal->getMessage());
        } catch (ReportNotFound $refusal) {
            return $this->responder->problem(StatusCodeInterface::STATUS_NOT_FOUND, $refusal->getMessage());
        } catch (NotAllowed $refusal) {
            return $this->responder->problem(StatusCodeInterface::STATUS_FORBIDDEN, $refusal->getMessage());
        } catch (InvalidTransition $refusal) {
            return $this->responder->problem(StatusCodeInterface::STATUS_CONFLICT, $refusal->getMessage());
        }
    }
}
