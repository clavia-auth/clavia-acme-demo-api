<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Test\Unit\Architecture;

use Acme\Expenses\Adapter\Primary\Http\Routes;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

use function array_keys;
use function dirname;
use function is_array;
use function sort;
use function strtoupper;

/** The OpenAPI document is the API's contract: its operations and the routes are the same set. */
final class RoutesMatchTheDocumentTest extends TestCase
{
    public function testTheDocumentDescribesExactlyTheRoutes(): void
    {
        $document = Yaml::parseFile(dirname(__DIR__, 3) . '/docs/openapi/acme-api.yaml');
        self::assertIsArray($document);
        $paths = $document['paths'] ?? [];
        self::assertIsArray($paths);

        $described = [];
        foreach ($paths as $path => $operations) {
            self::assertIsArray($operations);
            foreach (array_keys($operations) as $method) {
                // A path may carry `parameters` of its own (OpenAPI 3.0.3 §4.7.9.1): shared by its operations,
                // and not one itself.
                if ($method === 'parameters') {
                    continue;
                }
                $described[] = strtoupper((string) $method) . ' ' . $path;
            }
        }
        $routes = [];
        foreach (Routes::all() as $route) {
            $routes[] = $route['method'] . ' ' . $route['path'];
        }
        sort($described);
        sort($routes);

        self::assertSame($routes, $described);
        self::assertTrue(is_array($document['info'] ?? null));
    }
}
