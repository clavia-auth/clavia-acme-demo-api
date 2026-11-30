<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Adapter\Secondary\Clavia;

use Acme\Expenses\Application\Port\People;
use Clavia\Sdk\ClaviaError;
use Clavia\Sdk\Management\ManagementClient;
use Clavia\Sdk\Management\ManagementError;
use Fig\Http\Message\StatusCodeInterface;
use InvalidArgumentException;
use Override;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
use Psr\SimpleCache\InvalidArgumentException as InvalidCacheKey;
use Throwable;

use function array_unique;
use function hash;
use function is_string;
use function trim;

/**
 * {@see People} from Clavia's Management API (`GET /users/{id}`, `read:users`), asked by the API's own client and
 * remembered a few minutes, so a list of fifty reports by five people asks five times at most, and rarely.
 *
 * A person Clavia does not know (404) is skipped. Any other failure — Clavia unreachable, the grant missing — is
 * logged once and ends the lookups of this answer: the reports are shown without names rather than late.
 */
final readonly class ManagementPeople implements People
{
    /** How long a name is remembered: a renamed person shows under the old one at most this long. */
    public const int REMEMBER_SECONDS = 300;

    public function __construct(
        private ManagementClient $management,
        private CacheInterface $cache,
        private LoggerInterface $logger,
    ) {
    }

    #[Override]
    public function namesOf(array $subjects): array
    {
        $names = [];
        $asking = true;
        foreach (array_unique($subjects) as $subject) {
            $key = 'person-name.' . hash('sha256', $subject);
            $known = $this->remembered($key);
            if ($known !== null) {
                $names[$subject] = $known;
                continue;
            }
            if (!$asking) {
                continue;
            }

            try {
                $name = self::nameOf($this->management->users()->get($subject));
            } catch (ManagementError $refusal) {
                if ($refusal->status === StatusCodeInterface::STATUS_NOT_FOUND) {
                    continue;
                }
                $asking = $this->gaveUp($refusal);
                continue;
            } catch (ClaviaError | InvalidArgumentException $failure) {
                $asking = $this->gaveUp($failure);
                continue;
            }
            if ($name === null) {
                continue;
            }
            $names[$subject] = $name;
            $this->remember($key, $name);
        }

        return $names;
    }

    /**
     * The name Clavia holds, or the given and family names it was made of, or none.
     *
     * @psalm-suppress MixedAssignment the answer is decoded JSON: each value is checked with is_string() below
     * @param array<array-key, mixed> $user
     */
    private static function nameOf(array $user): ?string
    {
        $name = $user['name'] ?? null;
        if (is_string($name) && trim($name) !== '') {
            return trim($name);
        }
        $given = $user['given_name'] ?? null;
        $family = $user['family_name'] ?? null;
        $parts = trim((is_string($given) ? $given : '') . ' ' . (is_string($family) ? $family : ''));

        return $parts === '' ? null : $parts;
    }

    /** @psalm-suppress MixedAssignment whatever the cache holds is checked with is_string() below */
    private function remembered(string $key): ?string
    {
        try {
            $name = $this->cache->get($key);
        } catch (InvalidCacheKey) {
            return null;
        }

        return is_string($name) ? $name : null;
    }

    private function remember(string $key, string $name): void
    {
        try {
            $this->cache->set($key, $name, self::REMEMBER_SECONDS);
        } catch (InvalidCacheKey) {
            // Not remembered: the next answer asks again, which is slower and no less right.
        }
    }

    /** Logs why, and says to stop asking: false, always. */
    private function gaveUp(Throwable $why): bool
    {
        $this->logger->warning('[people] names are not shown: Clavia did not answer', [
            'error' => $why::class,
            'message' => $why->getMessage(),
        ]);

        return false;
    }
}
