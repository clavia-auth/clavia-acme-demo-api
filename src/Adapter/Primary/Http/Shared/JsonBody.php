<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Adapter\Primary\Http\Shared;

use JsonException;
use Psr\Http\Message\ServerRequestInterface;

use function is_array;
use function is_int;
use function is_string;
use function json_decode;

use const JSON_THROW_ON_ERROR;

/**
 * The one door a request body comes through: JSON, one object, read member by member. A refusal names the member
 * and never repeats what was sent.
 */
final readonly class JsonBody
{
    /** @param array<array-key, mixed> $members */
    private function __construct(private array $members)
    {
    }

    /** @throws MalformedBody when the body is not one JSON object. */
    public static function of(ServerRequestInterface $request): self
    {
        try {
            /** @var mixed $data */
            $data = json_decode((string) $request->getBody(), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw MalformedBody::notAJsonObject();
        }
        if (!is_array($data)) {
            throw MalformedBody::notAJsonObject();
        }

        /** @var array<array-key, mixed> $data */
        return new self($data);
    }

    /** @throws MalformedBody when the member is missing or not a string. */
    public function text(string $name): string
    {
        /** @var mixed $value */
        $value = $this->members[$name] ?? null;

        return is_string($value) ? $value : throw MalformedBody::member($name, 'a string');
    }

    /** @throws MalformedBody when the member is missing or not a whole number. */
    public function integer(string $name): int
    {
        /** @var mixed $value */
        $value = $this->members[$name] ?? null;

        return is_int($value) ? $value : throw MalformedBody::member($name, 'a whole number');
    }
}
