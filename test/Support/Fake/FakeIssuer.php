<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Test\Support\Fake;

use GuzzleHttp\Psr7\Response;
use Override;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

use function array_filter;
use function array_values;
use function is_string;
use function json_encode;
use function parse_str;
use function time;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;

/**
 * Clavia as the API sees it over the network: the discovery document, the key set and the introspection endpoint
 * (RFC 7662), on a PSR-18 client. A token it was not told about is inactive, as at Clavia. Every request is recorded.
 */
final class FakeIssuer implements ClientInterface
{
    public const string ISSUER = 'https://auth.example.com';
    public const string DISCOVERY = self::ISSUER . '/.well-known/openid-configuration';
    public const string JWKS = self::ISSUER . '/.well-known/jwks.json';
    public const string INTROSPECTION = self::ISSUER . '/oauth2/introspect';

    /** @var list<RequestInterface> */
    public array $requests = [];

    /** Whether the issuer cannot be reached at all. */
    public bool $down = false;

    /** @var array<string, array<string, mixed>> the introspection answer of each token */
    private array $tokens = [];

    /** @param array<string, mixed> $claims what the issuer says about the token, over the usual active answer */
    public function issue(string $token, array $claims, string $audience): void
    {
        $this->tokens[$token] = $claims + [
            'active' => true,
            'iss' => self::ISSUER,
            'aud' => $audience,
            'token_type' => 'Bearer',
            'exp' => time() + 300,
        ];
    }

    /** @return list<RequestInterface> the requests that went to the introspection endpoint */
    public function introspections(): array
    {
        return array_values(array_filter(
            $this->requests,
            static fn (RequestInterface $request): bool => (string) $request->getUri() === self::INTROSPECTION,
        ));
    }

    #[Override]
    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;
        if ($this->down) {
            throw new class ('Issuer unreachable.') extends RuntimeException implements ClientExceptionInterface {
            };
        }

        return match ((string) $request->getUri()) {
            self::DISCOVERY => $this->json([
                'issuer' => self::ISSUER,
                'jwks_uri' => self::JWKS,
                'introspection_endpoint' => self::INTROSPECTION,
            ]),
            self::JWKS => $this->json(['keys' => []]),
            self::INTROSPECTION => $this->json($this->introspect((string) $request->getBody())),
            default => new Response(404),
        };
    }

    /** @return array<string, mixed> */
    private function introspect(string $form): array
    {
        parse_str($form, $fields);
        /** @var mixed $token */
        $token = $fields['token'] ?? null;

        return is_string($token) && isset($this->tokens[$token]) ? $this->tokens[$token] : ['active' => false];
    }

    /** @param array<string, mixed> $body */
    private function json(array $body): ResponseInterface
    {
        return new Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
        );
    }
}
