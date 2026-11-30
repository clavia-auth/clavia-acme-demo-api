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
use function rawurldecode;
use function str_starts_with;
use function strlen;
use function substr;
use function time;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;

/**
 * Clavia as the API sees it over the network: the discovery document, the key set and the introspection endpoint
 * (RFC 7662), on a PSR-18 client. A token it was not told about is inactive, as at Clavia. Every request is recorded.
 *
 * Also the little of the Management API the API reads: a client-credentials token, and `GET /users/{id}` for the
 * people it was told about; anybody else is a 404, as at Clavia.
 */
final class FakeIssuer implements ClientInterface
{
    public const string ISSUER = 'https://auth.example.com';
    public const string DISCOVERY = self::ISSUER . '/.well-known/openid-configuration';
    public const string JWKS = self::ISSUER . '/.well-known/jwks.json';
    public const string INTROSPECTION = self::ISSUER . '/oauth2/introspect';
    public const string TOKEN = self::ISSUER . '/oauth2/token';
    public const string MANAGEMENT = 'https://management.example.com/api/v1';
    public const string MANAGEMENT_AUDIENCE = self::MANAGEMENT . '/';

    /** @var list<RequestInterface> */
    public array $requests = [];

    /** Whether the issuer cannot be reached at all. */
    public bool $down = false;

    /** The status the Management API answers every lookup with (a 403 for a missing grant, say), or null. */
    public ?int $managementRefusal = null;

    /** @var array<string, array<string, mixed>> the introspection answer of each token */
    private array $tokens = [];

    /** @var array<string, array<string, mixed>> the Management API's account of each person, by id */
    private array $people = [];

    public function person(string $id, ?string $name, ?string $givenName = null, ?string $familyName = null): void
    {
        $this->people[$id] = [
            'id' => $id,
            'connection' => 'Username-Password-Authentication',
            'email' => $id . '@acme.test',
            'email_verified' => true,
            'is_active' => true,
            'has_password' => true,
            'mfa_enrolled' => false,
            'passkey_count' => 0,
            'name' => $name,
            'given_name' => $givenName,
            'family_name' => $familyName,
            'nickname' => null,
            'picture' => null,
            'locale' => null,
            'created_at' => '2026-01-01T00:00:00Z',
            'updated_at' => '2026-01-01T00:00:00Z',
            'app_metadata' => [],
        ];
    }

    /** @return list<RequestInterface> the requests that asked the Management API who somebody is */
    public function lookups(): array
    {
        return array_values(array_filter(
            $this->requests,
            static fn (RequestInterface $request): bool => str_starts_with(
                (string) $request->getUri(),
                self::MANAGEMENT . '/users/',
            ),
        ));
    }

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

        $uri = (string) $request->getUri();
        if (str_starts_with($uri, self::MANAGEMENT . '/users/')) {
            return $this->user(rawurldecode(substr($uri, strlen(self::MANAGEMENT . '/users/'))));
        }

        return match ($uri) {
            self::DISCOVERY => $this->json([
                'issuer' => self::ISSUER,
                'jwks_uri' => self::JWKS,
                'introspection_endpoint' => self::INTROSPECTION,
                'token_endpoint' => self::TOKEN,
            ]),
            self::TOKEN => $this->json([
                'access_token' => 'management-token',
                'token_type' => 'Bearer',
                'expires_in' => 3600,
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

    private function user(string $id): ResponseInterface
    {
        if ($this->managementRefusal !== null) {
            return new Response(
                $this->managementRefusal,
                ['Content-Type' => 'application/problem+json'],
                json_encode(
                    ['type' => 'about:blank', 'title' => 'Refused', 'status' => $this->managementRefusal],
                    JSON_THROW_ON_ERROR,
                ),
            );
        }

        return isset($this->people[$id])
            ? $this->json($this->people[$id])
            : new Response(404, ['Content-Type' => 'application/problem+json'], '{"title":"Not Found","status":404}');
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
