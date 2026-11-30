<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Adapter\Secondary\Authorization;

use Acme\Expenses\Application\Authorization\Decisions;
use Acme\Expenses\Application\Authorization\Relationship;
use Acme\Expenses\Application\Authorization\Relationships;
use Acme\Expenses\Application\Expenses\NoDecision;
use Clavia\Sdk\IssuerUnavailable;
use Clavia\Sdk\Management\ClientCredentials;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Override;
use Psr\Log\LoggerInterface;
use Throwable;

use function count;
use function is_array;
use function is_bool;
use function is_string;
use function json_decode;
use function json_encode;
use function rawurlencode;
use function rtrim;

use const JSON_THROW_ON_ERROR;

/**
 * Clavia's Authorization API, as this API's own client speaks it: AuthZEN 1.0 over HTTP
 * (`docs/guides/fine-grained-authorization.md` in Clavia).
 *
 * The client credentials are the API's own, with the Authorization API as the audience; the SDK keeps the token
 * until it expires, so a decision is one request. Every failure is one {@see NoDecision} — never a decision — and
 * the reason is logged by endpoint and status, never with what was sent or what came back.
 */
final readonly class AccessApi implements Decisions, Relationships
{
    /** How many pages of a search to follow before calling it a question that was too broad. */
    private const int PAGES = 20;

    /** What the Authorization API takes in one write (clavia's docs/openapi/authorization-api.yaml). */
    private const int BATCH = 100;

    public function __construct(
        private ClientCredentials $credentials,
        private ClientInterface $http,
        private RequestFactoryInterface $requests,
        private StreamFactoryInterface $streams,
        /** The Authorization API's URL, which is also its audience: `https://management.{domain}/access`. */
        private string $baseUrl,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * May this subject take this action on this resource? Only `true` is a yes.
     *
     * @param array<string, mixed> $context what the model's conditions read, beside the facts Clavia adds
     * @throws NoDecision when there is no answer.
     */
    #[Override]
    public function allows(string $subject, string $action, string $type, string $id, array $context = []): bool
    {
        $question = [
            'subject' => ['type' => 'user', 'id' => $subject],
            'action' => ['name' => $action],
            'resource' => ['type' => $type, 'id' => $id],
        ];
        if ($context !== []) {
            $question['context'] = $context;
        }
        $answer = $this->send('/v1/evaluation', $question);
        /** @var mixed $decision */
        $decision = $answer['decision'] ?? null;

        return is_bool($decision) ? $decision : throw $this->refuse('evaluation', 'the answer has no decision');
    }

    /**
     * Which resources of this type may this subject take this action on, by identifier.
     *
     * @return list<string>
     * @throws NoDecision when there is no answer.
     */
    #[Override]
    public function resources(string $subject, string $action, string $type): array
    {
        $found = [];
        $token = null;
        for ($page = 0; $page < self::PAGES; $page++) {
            $question = [
                'subject' => ['type' => 'user', 'id' => $subject],
                'action' => ['name' => $action],
                'resource' => ['type' => $type],
            ];
            if ($token !== null) {
                $question['page'] = ['token' => $token];
            }
            $answer = $this->send('/v1/search/resource', $question);
            /** @var mixed $results */
            $results = $answer['results'] ?? [];
            if (!is_array($results)) {
                throw $this->refuse('search/resource', 'the answer has no results');
            }
            /** @var mixed $result */
            foreach ($results as $result) {
                /** @var mixed $id */
                $id = is_array($result) ? ($result['id'] ?? null) : null;
                if (is_string($id)) {
                    $found[] = $id;
                }
            }
            /** @var mixed $next */
            $next = is_array($answer['page'] ?? null) ? ($answer['page']['next_token'] ?? null) : null;
            $token = is_string($next) && $next !== '' ? $next : null;
            if ($token === null) {
                return $found;
            }
        }

        return $found;
    }

    #[Override]
    public function write(array $relationships): void
    {
        if ($relationships === []) {
            return;
        }
        $writes = [];
        foreach ($relationships as $relationship) {
            $writes[] = self::asJson($relationship);
        }
        $this->send('/v1/relationships', ['writes' => $writes]);
    }

    #[Override]
    public function forget(string $resourceType, string $resourceId): void
    {
        // What was written on the resource is what there is to forget, read back rather than guessed: a report
        // whose team changed hands still goes in one piece. At most a hundred go in a write.
        $deletes = [];
        foreach ($this->of($resourceType, $resourceId) as $relationship) {
            $deletes[] = self::asJson($relationship);
            if (count($deletes) === self::BATCH) {
                $this->send('/v1/relationships', ['deletes' => $deletes]);
                $deletes = [];
            }
        }
        if ($deletes !== []) {
            $this->send('/v1/relationships', ['deletes' => $deletes]);
        }
    }

    /** @return array<string, mixed> one relationship, in the Authorization API's shape. */
    private static function asJson(Relationship $relationship): array
    {
        $subject = ['type' => $relationship->subjectType, 'id' => $relationship->subjectId];
        if ($relationship->subjectRelation !== null) {
            $subject['relation'] = $relationship->subjectRelation;
        }
        $write = [
            'resource' => ['type' => $relationship->resourceType, 'id' => $relationship->resourceId],
            'relation' => $relationship->relation,
            'subject' => $subject,
        ];
        if ($relationship->conditionName !== null) {
            $write['condition'] = [
                'name' => $relationship->conditionName,
                'context' => $relationship->conditionContext,
            ];
        }

        return $write;
    }

    #[Override]
    public function of(string $resourceType, string $resourceId): array
    {
        $found = [];
        $token = null;
        for ($page = 0; $page < self::PAGES; $page++) {
            $query = '?object=' . rawurlencode($resourceType . ':' . $resourceId) . '&page_size=100';
            if ($token !== null) {
                $query .= '&page_token=' . rawurlencode($token);
            }
            $answer = $this->get('/v1/relationships' . $query);
            /** @var mixed $items */
            $items = $answer['items'] ?? [];
            if (!is_array($items)) {
                throw $this->refuse('relationships', 'the answer has no items');
            }
            /** @var mixed $item */
            foreach ($items as $item) {
                $relationship = is_array($item) ? self::fromJson($item) : null;
                if ($relationship !== null) {
                    $found[] = $relationship;
                }
            }
            /** @var mixed $next */
            $next = $answer['next_page_token'] ?? null;
            $token = is_string($next) && $next !== '' ? $next : null;
            if ($token === null) {
                return $found;
            }
        }

        return $found;
    }

    /**
     * @param array<array-key, mixed> $item
     * @return Relationship|null null for anything this version cannot read, which it then treats as missing
     */
    private static function fromJson(array $item): ?Relationship
    {
        /** @var mixed $resource */
        $resource = $item['resource'] ?? null;
        /** @var mixed $subject */
        $subject = $item['subject'] ?? null;
        /** @var mixed $relation */
        $relation = $item['relation'] ?? null;
        if (!is_array($resource) || !is_array($subject) || !is_string($relation)) {
            return null;
        }
        /** @var mixed $resourceType */
        $resourceType = $resource['type'] ?? null;
        /** @var mixed $resourceId */
        $resourceId = $resource['id'] ?? null;
        /** @var mixed $subjectType */
        $subjectType = $subject['type'] ?? null;
        /** @var mixed $subjectId */
        $subjectId = $subject['id'] ?? null;
        if (
            !is_string($resourceType) || !is_string($resourceId)
            || !is_string($subjectType) || !is_string($subjectId)
        ) {
            return null;
        }
        $written = Relationship::of($resourceType, $resourceId, $relation, $subjectType, $subjectId);
        /** @var mixed $subjectRelation */
        $subjectRelation = $subject['relation'] ?? null;

        return is_string($subjectRelation) ? $written->ofEveryone($subjectRelation) : $written;
    }

    /**
     * @return array<string, mixed>
     * @throws NoDecision
     */
    private function get(string $path): array
    {
        try {
            $request = $this->requests
                ->createRequest('GET', rtrim($this->baseUrl, '/') . $path)
                ->withHeader('Authorization', 'Bearer ' . $this->credentials->token())
                ->withHeader('Accept', 'application/json');
            $response = $this->http->sendRequest($request);
        } catch (Throwable $failure) {
            throw $this->refuse($path, self::why($failure));
        }

        return $this->read($path, $response);
    }

    /**
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     * @throws NoDecision
     */
    private function send(string $path, array $body): array
    {
        try {
            $request = $this->requests
                ->createRequest('POST', rtrim($this->baseUrl, '/') . $path)
                ->withHeader('Authorization', 'Bearer ' . $this->credentials->token())
                ->withHeader('Content-Type', 'application/json')
                ->withHeader('Accept', 'application/json')
                ->withBody($this->streams->createStream(json_encode($body, JSON_THROW_ON_ERROR)));
            $response = $this->http->sendRequest($request);
        } catch (Throwable $failure) {
            throw $this->refuse($path, self::why($failure));
        }

        return $this->read($path, $response);
    }

    /**
     * Why a call never happened. The issuer refusing the client credentials is an OAuth error code
     * (`invalid_target` for an API this client holds no grant on), which is worth saying out loud: it is the one
     * failure an operator fixes with one command.
     */
    private static function why(Throwable $failure): string
    {
        return $failure instanceof IssuerUnavailable
            ? 'the issuer refused the client (' . ($failure->errorCode ?? $failure->problem->value) . ')'
            : $failure::class;
    }

    /**
     * @return array<string, mixed>
     * @throws NoDecision
     */
    private function read(string $path, ResponseInterface $response): array
    {
        $status = $response->getStatusCode();
        if ($status === 204) {
            return [];
        }
        if ($status !== 200) {
            // 400 and 422 are this API's own fault (a type the model lacks, a relationship it refuses) and 503 is
            // the engine's; either way there is no decision, and the body is never logged.
            throw $this->refuse($path, 'status ' . $status);
        }

        /** @var mixed $answer */
        $answer = json_decode((string) $response->getBody(), true);
        if (!is_array($answer)) {
            throw $this->refuse($path, 'the answer is not an object');
        }

        /** @var array<string, mixed> $answer */
        return $answer;
    }

    private function refuse(string $endpoint, string $reason): NoDecision
    {
        $this->logger->error('The Authorization API gave no answer.', ['endpoint' => $endpoint, 'reason' => $reason]);

        return NoDecision::fromTheEngine();
    }
}
