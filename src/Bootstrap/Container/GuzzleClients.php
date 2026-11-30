<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Bootstrap\Container;

use GuzzleHttp\Client;
use Psr\Http\Client\ClientInterface;

/**
 * The PSR-18 client the SDK is given: it follows no redirect (the SDK treats a 3xx from the issuer as a failure),
 * raises no exception on a status, and gives up after ten seconds.
 */
final class GuzzleClients
{
    public static function make(?string $caBundle): ClientInterface
    {
        return new Client([
            'timeout' => 10,
            'connect_timeout' => 5,
            'allow_redirects' => false,
            'http_errors' => false,
            'verify' => $caBundle ?? true,
        ]);
    }
}
