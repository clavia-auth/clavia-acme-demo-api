<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Test\Acceptance;

use Fig\Http\Message\StatusCodeInterface;

/** Filing a report and having it decided, as a client meets it: the scopes, the refusals and the statuses. */
final class ReportsTest extends AcceptanceTestCase
{
    private const string ALICE = 'alice-token';
    private const string BOB = 'bob-token';
    private const string DAVE = 'dave-token';

    public function testAnEmployeeFilesAReportAndFindsItInTheirList(): void
    {
        $this->employee(self::ALICE, 'alice');
        $this->issuer->person('alice', 'Alice Martin');

        $filed = $this->post('/v1/reports', $this->bearer(self::ALICE), [
            'title' => 'Taxi to the airport',
            'amount' => 4200,
            'currency' => 'EUR',
        ]);

        self::assertSame(StatusCodeInterface::STATUS_CREATED, $filed->getStatusCode());
        $report = self::body($filed);
        self::assertSame('draft', $report['status']);
        self::assertSame('alice', $report['employee_id']);
        self::assertSame('Alice Martin', $report['employee_name']);
        self::assertNull($report['decided_by_id']);
        self::assertNull($report['decided_by_name']);
        self::assertSame('/v1/reports/' . self::text($report, 'id'), $filed->getHeaderLine('Location'));

        $listed = self::body($this->get('/v1/reports', $this->bearer(self::ALICE)));
        $items = $listed['items'];
        self::assertIsArray($items);
        self::assertCount(1, $items);
    }

    public function testAScopeTheTokenLacksIsRefusedBeforeTheHandlerRuns(): void
    {
        $this->issuer->issue(self::ALICE, [
            'sub' => 'alice',
            'client_id' => 'acme-expenses',
            'scope' => 'read:expenses',
        ], self::AUDIENCE);

        $response = $this->post('/v1/reports', $this->bearer(self::ALICE), [
            'title' => 'Taxi',
            'amount' => 4200,
            'currency' => 'EUR',
        ]);

        self::assertSame(StatusCodeInterface::STATUS_FORBIDDEN, $response->getStatusCode());
        self::assertStringContainsString('insufficient_scope', $response->getHeaderLine('WWW-Authenticate'));
    }

    public function testARefusalSaysWhyInTheLogAndNoMoreThanThatToTheCaller(): void
    {
        $this->issuer->issue(self::ALICE, [
            'sub' => 'alice',
            'client_id' => 'acme-expenses',
            'scope' => 'read:expenses',
        ], self::AUDIENCE);

        $this->post('/v1/reports', $this->bearer(self::ALICE), ['title' => 'Taxi', 'amount' => 1, 'currency' => 'EUR']);

        // The caller is told "no"; the deployment is told which "no" it was. A 401 nobody can explain is the
        // worst answer an API gives an operator.
        self::assertSame([[
            'method' => 'POST',
            'path' => '/v1/reports',
            'status' => StatusCodeInterface::STATUS_FORBIDDEN,
            'error' => 'insufficient_scope',
        ]], $this->log->saying('Refused a request.'));
    }

    public function testATokenForAnotherApiIsRefusedAsAnInvalidToken(): void
    {
        $this->issuer->issue(self::ALICE, [
            'sub' => 'alice',
            'client_id' => 'acme-expenses',
            'scope' => 'read:expenses',
        ], 'https://elsewhere.test');

        $response = $this->get('/v1/reports', $this->bearer(self::ALICE));

        self::assertSame(StatusCodeInterface::STATUS_UNAUTHORIZED, $response->getStatusCode());
        self::assertSame('invalid_token', $this->log->saying('Refused a request.')[0]['error'] ?? null);
    }

    public function testSomebodyElsesReportIsMissingRatherThanForbidden(): void
    {
        $this->employee(self::ALICE, 'alice');
        $this->employee(self::BOB, 'bob');
        $id = $this->fileAs(self::ALICE);

        $response = $this->get('/v1/reports/' . $id, $this->bearer(self::BOB));

        self::assertSame(StatusCodeInterface::STATUS_NOT_FOUND, $response->getStatusCode());
    }

    public function testAManagerApprovesASubmittedReportButNotADraft(): void
    {
        $this->employee(self::ALICE, 'alice');
        $this->manager(self::BOB, 'bob');
        $this->issuer->person('alice', 'Alice Martin');
        $this->issuer->person('bob', null, 'Bob', 'Durand');
        $id = $this->fileAs(self::ALICE);

        $tooEarly = $this->post('/v1/reports/' . $id . '/approve', $this->bearer(self::BOB));
        self::assertSame(StatusCodeInterface::STATUS_CONFLICT, $tooEarly->getStatusCode());

        $this->post('/v1/reports/' . $id . '/submit', $this->bearer(self::ALICE));
        $approved = $this->post('/v1/reports/' . $id . '/approve', $this->bearer(self::BOB));

        self::assertSame(StatusCodeInterface::STATUS_OK, $approved->getStatusCode());
        $report = self::body($approved);
        self::assertSame('approved', $report['status']);
        self::assertSame('alice', $report['employee_id']);
        self::assertSame('Alice Martin', $report['employee_name']);
        self::assertSame('bob', $report['decided_by_id']);
        // No full name at Clavia: the given and family names it was made of.
        self::assertSame('Bob Durand', $report['decided_by_name']);
    }

    public function testADraftIsThrownAwayAndASubmittedReportIsNot(): void
    {
        $this->employee(self::ALICE, 'alice');
        $kept = $this->fileAs(self::ALICE);
        $thrownAway = $this->fileAs(self::ALICE);

        $gone = $this->delete('/v1/reports/' . $thrownAway, $this->bearer(self::ALICE));

        self::assertSame(StatusCodeInterface::STATUS_NO_CONTENT, $gone->getStatusCode());
        self::assertSame('', (string) $gone->getBody());
        self::assertSame('', $gone->getHeaderLine('Content-Type'), 'Nothing is said, so nothing describes it.');
        self::assertSame(
            StatusCodeInterface::STATUS_NOT_FOUND,
            $this->get('/v1/reports/' . $thrownAway, $this->bearer(self::ALICE))->getStatusCode(),
        );

        // Submitted, it is a record somebody has been asked to act on: the employee cannot erase it.
        $this->post('/v1/reports/' . $kept . '/submit', $this->bearer(self::ALICE));
        $refused = $this->delete('/v1/reports/' . $kept, $this->bearer(self::ALICE));

        self::assertSame(StatusCodeInterface::STATUS_CONFLICT, $refused->getStatusCode());
        self::assertSame(
            StatusCodeInterface::STATUS_OK,
            $this->get('/v1/reports/' . $kept, $this->bearer(self::ALICE))->getStatusCode(),
        );
    }

    public function testNobodyThrowsAwaySomebodyElsesDraft(): void
    {
        $this->employee(self::ALICE, 'alice');
        $this->employee(self::DAVE, 'dave');
        $this->manager(self::BOB, 'bob');
        $id = $this->fileAs(self::ALICE);

        // Dave cannot see it, so he is not told it exists; Bob can see everybody's, and it is still not his.
        self::assertSame(
            StatusCodeInterface::STATUS_NOT_FOUND,
            $this->delete('/v1/reports/' . $id, $this->bearer(self::DAVE))->getStatusCode(),
        );
        self::assertSame(
            StatusCodeInterface::STATUS_FORBIDDEN,
            $this->delete('/v1/reports/' . $id, $this->bearer(self::BOB))->getStatusCode(),
        );

        self::assertSame(
            StatusCodeInterface::STATUS_OK,
            $this->get('/v1/reports/' . $id, $this->bearer(self::ALICE))->getStatusCode(),
        );
    }

    public function testEachPersonIsAskedForOnceAndThenRemembered(): void
    {
        $this->employee(self::ALICE, 'alice');
        $this->issuer->person('alice', 'Alice Martin');
        $this->fileAs(self::ALICE);
        $this->fileAs(self::ALICE);

        $listed = self::body($this->get('/v1/reports', $this->bearer(self::ALICE)));

        $items = $listed['items'];
        self::assertIsArray($items);
        self::assertCount(2, $items);
        foreach ($items as $item) {
            self::assertIsArray($item);
            self::assertSame('Alice Martin', $item['employee_name']);
        }
        // Filing asked once; the second filing and the list read what was remembered.
        self::assertCount(1, $this->issuer->lookups());
    }

    public function testSomebodyClaviaDoesNotKnowIsShownByIdAlone(): void
    {
        $this->employee(self::ALICE, 'alice');

        $report = self::body($this->get('/v1/reports/' . $this->fileAs(self::ALICE), $this->bearer(self::ALICE)));

        self::assertSame('alice', $report['employee_id']);
        self::assertNull($report['employee_name']);
    }

    public function testAManagementApiThatRefusesLeavesTheNamesOutAndTheReportsIn(): void
    {
        $this->employee(self::ALICE, 'alice');
        $this->issuer->person('alice', 'Alice Martin');
        // The API's client was never granted read:users.
        $this->issuer->managementRefusal = StatusCodeInterface::STATUS_FORBIDDEN;

        $filed = $this->post('/v1/reports', $this->bearer(self::ALICE), [
            'title' => 'Taxi to the airport',
            'amount' => 4200,
            'currency' => 'EUR',
        ]);

        self::assertSame(StatusCodeInterface::STATUS_CREATED, $filed->getStatusCode());
        $report = self::body($filed);
        self::assertSame('alice', $report['employee_id']);
        self::assertNull($report['employee_name']);
    }

    public function testNobodyApprovesTheirOwn(): void
    {
        $this->manager(self::BOB, 'bob');
        $id = $this->fileAs(self::BOB);
        $this->post('/v1/reports/' . $id . '/submit', $this->bearer(self::BOB));

        $response = $this->post('/v1/reports/' . $id . '/approve', $this->bearer(self::BOB));

        self::assertSame(StatusCodeInterface::STATUS_FORBIDDEN, $response->getStatusCode());
    }

    public function testARequestBuiltWrongIsFourHundredAndAValueRefusedIsFourTwentyTwo(): void
    {
        $this->employee(self::ALICE, 'alice');

        $missing = $this->post('/v1/reports', $this->bearer(self::ALICE), ['amount' => 4200]);
        self::assertSame(StatusCodeInterface::STATUS_BAD_REQUEST, $missing->getStatusCode());

        $refused = $this->post('/v1/reports', $this->bearer(self::ALICE), [
            'title' => 'Taxi',
            'amount' => 0,
            'currency' => 'EUR',
        ]);
        self::assertSame(StatusCodeInterface::STATUS_UNPROCESSABLE_ENTITY, $refused->getStatusCode());

        $unknown = $this->get('/v1/reports/not-an-identifier', $this->bearer(self::ALICE));
        self::assertSame(StatusCodeInterface::STATUS_BAD_REQUEST, $unknown->getStatusCode());
    }

    public function testAProblemDocumentNeverRepeatsWhatWasSent(): void
    {
        $this->employee(self::ALICE, 'alice');

        $response = $this->post('/v1/reports', $this->bearer(self::ALICE), [
            'title' => 'a-secret-nobody-should-see',
            'amount' => 0,
            'currency' => 'EUR',
        ]);

        self::assertSame('application/problem+json', $response->getHeaderLine('Content-Type'));
        self::assertStringNotContainsString('a-secret-nobody-should-see', (string) $response->getBody());
    }

    /** @return array<string, string> */
    private function bearer(string $token): array
    {
        return ['Authorization' => 'Bearer ' . $token];
    }

    private function employee(string $token, string $subject): void
    {
        $this->issuer->issue($token, [
            'sub' => $subject,
            'client_id' => 'acme-expenses',
            'scope' => 'read:expenses write:expenses',
        ], self::AUDIENCE);
    }

    private function manager(string $token, string $subject): void
    {
        $this->issuer->issue($token, [
            'sub' => $subject,
            'client_id' => 'acme-expenses',
            'scope' => 'read:expenses write:expenses approve:expenses',
        ], self::AUDIENCE);
    }

    private function fileAs(string $token): string
    {
        $filed = self::body($this->post('/v1/reports', $this->bearer($token), [
            'title' => 'Taxi to the airport',
            'amount' => 4200,
            'currency' => 'EUR',
        ]));

        return self::text($filed, 'id');
    }

    /** @param array<string, mixed> $document */
    private static function text(array $document, string $key): string
    {
        $value = $document[$key] ?? null;
        self::assertIsString($value);

        return $value;
    }
}
