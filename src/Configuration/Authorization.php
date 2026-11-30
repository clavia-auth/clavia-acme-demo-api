<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Configuration;

/**
 * Which way the API decides who may do what with a report, `ACME_AUTHORIZATION`.
 *
 * `acme:provision` writes it into the credentials file compose reads, so a deployment follows what was actually
 * set up at Clavia: `relationships` once the model is in force, `scopes` on a Clavia that names no OpenFGA.
 */
enum Authorization: string
{
    /** The scopes the token carries, and nothing else. */
    case Scopes = 'scopes';

    /** Clavia's Authorization API, which asks OpenFGA from the relationships this API wrote. */
    case Relationships = 'relationships';

    public static function of(?string $value): self
    {
        return $value === null ? self::Scopes : (self::tryFrom($value) ?? throw InvalidSettings::because(
            'ACME_AUTHORIZATION',
            'is neither scopes nor relationships',
        ));
    }
}
