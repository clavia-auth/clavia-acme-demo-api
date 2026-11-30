<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Test\Support\Fake;

use Override;
use Psr\Log\AbstractLogger;
use Stringable;

use function str_starts_with;

/** What the API logged, so a test can say what a deployment would be told. */
final class RecordingLogger extends AbstractLogger
{
    /** @var list<array{level: string, message: string, context: array<array-key, mixed>}> */
    public array $lines = [];

    /** @param array<array-key, mixed> $context */
    #[Override]
    public function log(mixed $level, string | Stringable $message, array $context = []): void
    {
        $this->lines[] = ['level' => (string) $level, 'message' => (string) $message, 'context' => $context];
    }

    /**
     * The contexts of the lines whose message starts with this.
     *
     * @return list<array<array-key, mixed>>
     */
    public function saying(string $message): array
    {
        $found = [];
        foreach ($this->lines as $line) {
            if (str_starts_with($line['message'], $message)) {
                $found[] = $line['context'];
            }
        }

        return $found;
    }
}
