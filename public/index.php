<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

use Mezzio\Application;
use Mezzio\MiddlewareFactory;

(static function (): void {
    chdir(dirname(__DIR__));
    require 'vendor/autoload.php';

    // Whatever php.ini says: errors are logged, never shown, and every warning is an exception.
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    set_error_handler(static function (int $number, string $message, string $file, int $line): bool {
        throw new ErrorException($message, 0, $number, $file, $line);
    });

    $container = require 'config/container.php';
    $app = $container->get(Application::class);
    $factory = $container->get(MiddlewareFactory::class);
    (require 'config/pipeline.php')($app, $factory, $container);
    (require 'config/routes.php')($app, $factory, $container);
    $app->run();
})();
