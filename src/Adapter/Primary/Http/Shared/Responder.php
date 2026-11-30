<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Adapter\Primary\Http\Shared;

use Fig\Http\Message\StatusCodeInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;

use function json_encode;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;

/**
 * The one place a response is built: JSON for the API's own answers, RFC 9457 problem documents for its refusals,
 * both never cacheable. A refusal says what kind it is, never what was sent.
 */
final readonly class Responder
{
    public function __construct(
        private ResponseFactoryInterface $responses,
        private StreamFactoryInterface $streams,
    ) {
    }

    /** @param array<string, mixed> $data */
    public function json(array $data, int $status = StatusCodeInterface::STATUS_OK): ResponseInterface
    {
        return $this->build($status, 'application/json', $data);
    }

    /** Done, and nothing to say about it: no body, and no content type to describe one (RFC 9110 §15.3.5). */
    public function noContent(): ResponseInterface
    {
        return $this->responses
            ->createResponse(StatusCodeInterface::STATUS_NO_CONTENT)
            ->withHeader('Cache-Control', 'no-store');
    }

    /** A body that is not JSON (a document the API serves as it is), never cacheable either. */
    public function text(string $body, string $contentType): ResponseInterface
    {
        return $this->responses->createResponse(StatusCodeInterface::STATUS_OK)
            ->withHeader('Content-Type', $contentType)
            ->withHeader('Cache-Control', 'no-store')
            ->withBody($this->streams->createStream($body));
    }

    /** @param array<string, string> $headers */
    public function problem(int $status, string $title, array $headers = []): ResponseInterface
    {
        $response = $this->build($status, 'application/problem+json', [
            'type' => 'about:blank',
            'title' => $title,
            'status' => $status,
        ]);
        foreach ($headers as $name => $value) {
            $response = $response->withHeader($name, $value);
        }

        return $response;
    }

    /** @param array<string, mixed> $data */
    private function build(int $status, string $contentType, array $data): ResponseInterface
    {
        $body = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        return $this->responses->createResponse($status)
            ->withHeader('Content-Type', $contentType)
            ->withHeader('Cache-Control', 'no-store')
            ->withBody($this->streams->createStream($body));
    }
}
