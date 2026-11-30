<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Adapter\Primary\Cli;

use RuntimeException;

use function chmod;
use function dirname;
use function explode;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function is_dir;
use function ksort;
use function mkdir;
use function sprintf;
use function str_contains;
use function trim;
use function umask;

/**
 * A `KEY=value` file the credentials of the clients just made are written to, readable by their owner alone. Keys
 * written earlier stay unless they are given again: running provisioning twice never loses a secret it cannot ask
 * Clavia for a second time.
 */
final class CredentialsFile
{
    /** @param array<string, string> $values */
    public static function write(string $path, array $values): void
    {
        $merged = self::read($path);
        foreach ($values as $key => $value) {
            $merged[$key] = $value;
        }
        ksort($merged);

        $text = '';
        foreach ($merged as $key => $value) {
            $text .= $key . '=' . $value . "\n";
        }

        $directory = dirname($path);
        $previous = umask(0o077);
        try {
            if (!is_dir($directory) && !mkdir($directory, 0o700, true) && !is_dir($directory)) {
                throw new RuntimeException(sprintf('Cannot create %s.', $directory));
            }
            if (file_put_contents($path, $text) === false) {
                throw new RuntimeException(sprintf('Cannot write %s.', $path));
            }
            chmod($path, 0o600);
        } finally {
            umask($previous);
        }
    }

    /** @return array<string, string> */
    private static function read(string $path): array
    {
        if (!file_exists($path)) {
            return [];
        }
        $existing = [];
        foreach (explode("\n", (string) file_get_contents($path)) as $line) {
            if (trim($line) === '' || !str_contains($line, '=')) {
                continue;
            }
            $parts = explode('=', $line, 2);
            $existing[$parts[0]] = $parts[1] ?? '';
        }

        return $existing;
    }
}
