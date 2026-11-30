<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Adapter\Primary\Http\Shared;

use Acme\Expenses\Domain\Expenses\ReportId;
use Acme\Expenses\Domain\Shared\InvalidValue;
use Psr\Http\Message\ServerRequestInterface;

use function is_string;

/** The `{id}` of a report route, read once and held to the domain's shape. */
final readonly class PathReportId
{
    /** @throws MalformedBody when the path names no identifier this API could have issued. */
    public static function of(ServerRequestInterface $request): ReportId
    {
        /** @var mixed $value */
        $value = $request->getAttribute('id');
        if (!is_string($value)) {
            throw MalformedBody::member('id', 'a version 4 UUID');
        }

        try {
            return ReportId::fromString($value);
        } catch (InvalidValue) {
            throw MalformedBody::member('id', 'a version 4 UUID');
        }
    }
}
