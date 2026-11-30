<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Application\Provisioning;

use Acme\Expenses\Domain\Shared\InvalidValue;

use function file_get_contents;
use function is_array;
use function is_file;
use function json_decode;

use const JSON_THROW_ON_ERROR;

/**
 * Fine-grained authorization on the API: the model, and who may ask about it.
 *
 * The model is read from the file it is kept in (`resources/authorization/acme.json`, which
 * `resources/authorization/acme.fga` is the readable form of) and sent as it is: Clavia keeps the text it was
 * given, and writes a new version only when it differs from the one in force.
 */
final readonly class AuthorizationBlueprint
{
    /**
     * @param array<string, mixed> $model the model, in OpenFGA's JSON form
     * @param bool $denialReasons whether a denial says which kind it was; on in a demo, off where a caller is
     *        not to learn why
     */
    public function __construct(public array $model, public bool $denialReasons = true)
    {
    }

    /** @throws InvalidValue when the file is missing or is not a JSON object. */
    public static function fromFile(string $path): self
    {
        if (!is_file($path)) {
            throw new InvalidValue('The authorization model is not at ' . $path . '.');
        }
        /** @var mixed $model */
        $model = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($model)) {
            throw new InvalidValue('The authorization model is a JSON object.');
        }

        /** @var array<string, mixed> $model */
        return new self($model);
    }
}
