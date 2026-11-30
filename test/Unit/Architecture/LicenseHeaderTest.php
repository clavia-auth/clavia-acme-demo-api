<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Test\Unit\Architecture;

use PHPUnit\Framework\TestCase;

use function dirname;
use function file_get_contents;
use function is_dir;
use function scandir;
use function str_ends_with;
use function str_starts_with;
use function trim;

/** Every PHP file starts with the BSD-3 header in `.docheader`. */
final class LicenseHeaderTest extends TestCase
{
    public function testEveryPhpFileCarriesTheHeader(): void
    {
        $root = dirname(__DIR__, 3);
        $header = trim((string) file_get_contents($root . '/.docheader'));
        $files = [$root . '/bin/acme'];
        foreach (['src', 'test', 'config', 'public'] as $directory) {
            $files = [...$files, ...$this->phpFiles($root . '/' . $directory)];
        }

        foreach ($files as $file) {
            self::assertTrue(
                str_starts_with((string) file_get_contents($file), "<?php\n\n" . $header)
                    || $this->afterShebang($file, $header),
                $file . ' does not start with the licence header.',
            );
        }
    }

    private function afterShebang(string $file, string $header): bool
    {
        return str_starts_with((string) file_get_contents($file), "#!/usr/bin/env php\n<?php\n\n" . $header);
    }

    /** @return list<string> */
    private function phpFiles(string $directory): array
    {
        $found = [];
        $entries = scandir($directory);
        foreach ($entries === false ? [] : $entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $directory . '/' . $entry;
            if (is_dir($path)) {
                $found = [...$found, ...$this->phpFiles($path)];
            } elseif (str_ends_with($path, '.php')) {
                $found[] = $path;
            }
        }

        return $found;
    }
}
