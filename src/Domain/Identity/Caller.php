<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Domain\Identity;

use Acme\Expenses\Domain\Shared\InvalidValue;

use function array_is_list;
use function array_unique;
use function in_array;
use function mb_strlen;

/**
 * The party a request acts for, once its token has been accepted. The adapter that checked the token translates it
 * into this: nothing in the domain or the application knows what a token is.
 */
final readonly class Caller
{
    /** @param list<string> $scopes */
    private function __construct(
        public CallerKind $kind,
        public string $subject,
        public array $scopes,
        public ?string $assurance,
    ) {
        if ($subject === '' || mb_strlen($subject) > 255) {
            throw new InvalidValue('A caller has a subject of 1 to 255 characters.');
        }
        if (!array_is_list($scopes) || array_unique($scopes) !== $scopes) {
            throw new InvalidValue('A caller\'s scopes are a list without repeats.');
        }
    }

    /**
     * @param list<string> $scopes
     * @param string|null $assurance the `acr` of the sign-in, null for a single factor
     */
    public static function person(string $subject, array $scopes, ?string $assurance): self
    {
        return new self(CallerKind::Person, $subject, $scopes, $assurance);
    }

    /** @param list<string> $scopes */
    public static function application(string $clientId, array $scopes): self
    {
        return new self(CallerKind::Application, $clientId, $scopes, null);
    }

    public function holds(string $scope): bool
    {
        return in_array($scope, $this->scopes, true);
    }
}
