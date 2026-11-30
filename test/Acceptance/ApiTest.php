<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Test\Acceptance;

use Acme\Expenses\Test\Support\Fake\FakeIssuer;
use Fig\Http\Message\StatusCodeInterface;
use Symfony\Component\Yaml\Yaml;

use function array_keys;
use function array_map;
use function array_values;
use function base64_encode;
use function dirname;
use function file_get_contents;
use function parse_str;
use function sort;
use function str_contains;
use function str_starts_with;
use function strval;

/** The API as a client meets it, from `GET /healthz` to a refused token. */
final class ApiTest extends AcceptanceTestCase
{
    private const string TOKEN = 'opaque-access-token';

    public function testItAnswersWithoutAskingTheIssuer(): void
    {
        $response = $this->get('/healthz');

        self::assertSame(StatusCodeInterface::STATUS_OK, $response->getStatusCode());
        self::assertSame(['status' => 'ok'], self::body($response));
        self::assertSame([], $this->issuer->requests);
    }

    public function testItNamesItsAuthorizationServer(): void
    {
        $response = $this->get('/.well-known/oauth-protected-resource');

        self::assertSame(StatusCodeInterface::STATUS_OK, $response->getStatusCode());
        $metadata = self::body($response);
        self::assertSame(self::AUDIENCE, $metadata['resource']);
        self::assertSame([FakeIssuer::ISSUER], $metadata['authorization_servers']);
    }

    public function testItServesItsAuthorizationModelToAnybody(): void
    {
        $response = $this->get('/v1/authorization-model');

        self::assertSame(StatusCodeInterface::STATUS_OK, $response->getStatusCode());
        self::assertSame('text/plain; charset=utf-8', $response->getHeaderLine('Content-Type'));
        self::assertSame(
            file_get_contents(dirname(__DIR__, 2) . '/resources/authorization/acme.fga'),
            (string) $response->getBody(),
        );
        self::assertSame([], $this->issuer->requests);
    }

    public function testNoTokenIsAChallengeThatPointsAtTheMetadata(): void
    {
        $response = $this->get('/v1/me');

        self::assertSame(StatusCodeInterface::STATUS_UNAUTHORIZED, $response->getStatusCode());
        $challenge = $response->getHeaderLine('WWW-Authenticate');
        self::assertStringStartsWith('Bearer', $challenge);
        self::assertStringContainsString(
            'resource_metadata="' . self::AUDIENCE . '/.well-known/oauth-protected-resource"',
            $challenge,
        );
        self::assertSame([], $this->issuer->introspections());
    }

    public function testAPersonIsDescribedByTheirTokenAndNothingElse(): void
    {
        $this->issuer->issue(self::TOKEN, [
            'sub' => 'user-1',
            'client_id' => 'acme-expenses',
            'scope' => 'read:expenses write:expenses',
        ], self::AUDIENCE);

        $response = $this->get('/v1/me', ['Authorization' => 'Bearer ' . self::TOKEN]);

        self::assertSame(StatusCodeInterface::STATUS_OK, $response->getStatusCode());
        self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
        $me = self::body($response);
        self::assertSame([
            'kind' => 'person',
            'subject' => 'user-1',
            'scopes' => ['read:expenses', 'write:expenses'],
            'assurance' => null,
        ], $me);
        self::assertStringNotContainsString(self::TOKEN, (string) $response->getBody());
    }

    public function testTheAnswerHasExactlyTheShapeTheDocumentPromises(): void
    {
        $this->issueEmptyPerson();

        $answered = self::body($this->get('/v1/me', ['Authorization' => 'Bearer ' . self::TOKEN]));
        $names = array_keys($answered);
        $promised = self::promisedByTheDocument();
        sort($promised);
        sort($names);

        self::assertSame($promised, $names);
    }

    /** @return list<string> the members `docs/openapi/acme-api.yaml` requires of a `Me` */
    private static function promisedByTheDocument(): array
    {
        $document = Yaml::parseFile(dirname(__DIR__, 2) . '/docs/openapi/acme-api.yaml');
        self::assertIsArray($document);
        $components = $document['components'] ?? null;
        self::assertIsArray($components);
        $schemas = $components['schemas'] ?? null;
        self::assertIsArray($schemas);
        $me = $schemas['Me'] ?? null;
        self::assertIsArray($me);
        $required = $me['required'] ?? null;
        self::assertIsArray($required);

        return array_values(array_map(strval(...), $required));
    }

    public function testAClientActingAsItselfIsAnApplication(): void
    {
        $this->issuer->issue(self::TOKEN, [
            'sub' => 'acme-sync',
            'client_id' => 'acme-sync',
            'scope' => 'export:expenses',
        ], self::AUDIENCE);

        $me = self::body($this->get('/v1/me', ['Authorization' => 'Bearer ' . self::TOKEN]));

        self::assertSame('application', $me['kind']);
        self::assertSame('acme-sync', $me['subject']);
    }

    public function testTheAPIAsksTheIssuerAsItsOwnClient(): void
    {
        $this->issueEmptyPerson();

        $this->get('/v1/me', ['Authorization' => 'Bearer ' . self::TOKEN]);

        $asked = $this->issuer->introspections();
        self::assertCount(1, $asked);
        self::assertStringStartsWith('Basic ', $asked[0]->getHeaderLine('Authorization'));
        self::assertSame(
            'Basic ' . base64_encode(self::API_CLIENT_ID . ':' . self::API_CLIENT_SECRET),
            $asked[0]->getHeaderLine('Authorization'),
        );
        parse_str((string) $asked[0]->getBody(), $form);
        self::assertSame(self::TOKEN, $form['token']);
    }

    public function testAnInactiveTokenIsRefused(): void
    {
        $response = $this->get('/v1/me', ['Authorization' => 'Bearer unknown-token']);

        self::assertSame(StatusCodeInterface::STATUS_UNAUTHORIZED, $response->getStatusCode());
        self::assertStringContainsString('error="invalid_token"', $response->getHeaderLine('WWW-Authenticate'));
        self::assertStringNotContainsString('unknown-token', (string) $response->getBody());
    }

    public function testATokenForAnotherApiIsRefused(): void
    {
        $this->issuer->issue(
            self::TOKEN,
            ['sub' => 'user-1', 'client_id' => 'acme-expenses', 'scope' => 'read:expenses'],
            'https://another-api.example.com',
        );

        $response = $this->get('/v1/me', ['Authorization' => 'Bearer ' . self::TOKEN]);

        self::assertSame(StatusCodeInterface::STATUS_UNAUTHORIZED, $response->getStatusCode());
        self::assertStringContainsString('error="invalid_token"', $response->getHeaderLine('WWW-Authenticate'));
    }

    public function testAnIssuerThatCannotBeReachedIsUnavailableNotAnAcceptance(): void
    {
        $this->issueEmptyPerson();
        $this->issuer->down = true;

        $response = $this->get('/v1/me', ['Authorization' => 'Bearer ' . self::TOKEN]);

        self::assertSame(StatusCodeInterface::STATUS_SERVICE_UNAVAILABLE, $response->getStatusCode());
    }

    private function issueEmptyPerson(): void
    {
        $this->issuer->issue(
            self::TOKEN,
            ['sub' => 'user-1', 'client_id' => 'acme-expenses', 'scope' => ''],
            self::AUDIENCE,
        );
    }

    public function testAnUnknownPathIsAProblemDocument(): void
    {
        $response = $this->get('/nothing-here');

        self::assertSame(StatusCodeInterface::STATUS_NOT_FOUND, $response->getStatusCode());
        self::assertSame('application/problem+json', $response->getHeaderLine('Content-Type'));
        self::assertSame(StatusCodeInterface::STATUS_NOT_FOUND, self::body($response)['status']);
    }

    public function testARouteAnswersOnlyTheMethodsItLists(): void
    {
        $response = $this->post('/v1/me', ['Authorization' => 'Bearer ' . self::TOKEN]);

        self::assertSame(StatusCodeInterface::STATUS_METHOD_NOT_ALLOWED, $response->getStatusCode());
        self::assertSame([], $this->issuer->introspections());
        self::assertTrue(str_contains($response->getHeaderLine('Allow'), 'GET'));
        self::assertFalse(str_starts_with($response->getHeaderLine('Allow'), 'HEAD'));
    }
}
