<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Adapter\Primary\Http\Middleware;

use Fig\Http\Message\StatusCodeInterface;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;

use function preg_match;

/**
 * Says in the log why a request was refused.
 *
 * A 401 with nothing behind it is the worst answer an API gives an operator: the caller is told no more than
 * "unauthorized", which is right, and the deployment is told nothing at all, which is not. The guard already
 * names the reason in its `WWW-Authenticate` challenge (RFC 6750 §3), so this records that — the method, the
 * path, the status and the error code — and never the token, the challenge's description or the body.
 *
 * It is piped around everything, so it covers the refusals the guards answer before a handler runs as well as
 * those {@see ExpectedRefusals} maps.
 */
final readonly class LogRefusals implements MiddlewareInterface
{
    /** The code of an RFC 6750 challenge: `Bearer error="invalid_token", …`. */
    private const string ERROR = '/error="([a-z_]{1,64})"/';

    public function __construct(private LoggerInterface $logger)
    {
    }

    #[Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);
        $status = $response->getStatusCode();
        if ($status !== StatusCodeInterface::STATUS_UNAUTHORIZED && $status !== StatusCodeInterface::STATUS_FORBIDDEN) {
            return $response;
        }

        $challenge = $response->getHeaderLine('WWW-Authenticate');
        $this->logger->info('Refused a request.', [
            'method' => $request->getMethod(),
            'path' => $request->getUri()->getPath(),
            'status' => $status,
            // `invalid_token` (expired, for another API, a subject gone), `insufficient_scope` (the route needs
            // one the token does not carry), or none: a refusal of this report rather than of this token.
            'error' => preg_match(self::ERROR, $challenge, $found) === 1 ? $found[1] : 'none',
        ]);

        return $response;
    }
}
