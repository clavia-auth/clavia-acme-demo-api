<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Test\Unit\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function dirname;
use function file_get_contents;
use function is_array;
use function preg_match_all;
use function str_contains;
use function str_ends_with;
use function str_starts_with;

use const PREG_SET_ORDER;

/**
 * The cheap, unarguable version of the hexagon's first two rules, beside deptrac: the `use` statements of the domain,
 * the application and the configuration name nothing from outside their own rings. (A name with no namespace is PHP's
 * own: `InvalidArgumentException`, `SensitiveParameter`.)
 */
final class DependencyRuleTest extends TestCase
{
    /** @return iterable<string, array{string, list<string>}> */
    public static function rings(): iterable
    {
        yield 'domain imports nothing' => ['src/Domain', ['Acme\\Expenses\\Domain\\']];
        yield 'application imports the domain' => [
            'src/Application',
            ['Acme\\Expenses\\Domain\\', 'Acme\\Expenses\\Application\\'],
        ];
        yield 'configuration imports nothing' => ['src/Configuration', ['Acme\\Expenses\\Configuration\\']];
    }

    /** @param list<string> $allowed */
    #[DataProvider('rings')]
    public function testARingImportsOnlyWhatPointsInward(string $directory, array $allowed): void
    {
        $root = dirname(__DIR__, 3);
        $files = $this->phpFiles($root . '/' . $directory);
        self::assertNotSame([], $files, 'No file found in ' . $directory);

        foreach ($files as $file) {
            $source = (string) file_get_contents($file);
            preg_match_all(
                '/^use\s+(?!function\b|const\b)([A-Za-z0-9_\\\\]+)(?:\s+as\s+\w+)?;/m',
                $source,
                $uses,
                PREG_SET_ORDER,
            );
            foreach ($uses as $use) {
                $name = $use[1];
                if (!str_contains($name, '\\')) {
                    continue;
                }
                $ok = false;
                foreach ($allowed as $prefix) {
                    $ok = $ok || str_starts_with($name, $prefix);
                }
                self::assertTrue($ok, $file . ' imports ' . $name . ', which points outward.');
            }
        }
    }

    /** @return list<string> */
    private function phpFiles(string $directory): array
    {
        $found = [];
        $entries = scandir($directory);
        if (!is_array($entries)) {
            return [];
        }
        foreach ($entries as $entry) {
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
