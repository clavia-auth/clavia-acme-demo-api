<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Test\Acceptance;

use Acme\Expenses\Domain\Expenses\ExpenseReportRepository;
use Acme\Expenses\Domain\Shared\Clock;
use Acme\Expenses\Test\Support\Fake\FakeIssuer;
use Acme\Expenses\Test\Support\Fake\FrozenClock;
use Acme\Expenses\Test\Support\Fake\InMemoryExpenseReports;
use Acme\Expenses\Test\Support\Fake\RecordingLogger;
use Clavia\Sdk\InMemoryReplayCache;
use Clavia\Sdk\ReplayCache;
use GuzzleHttp\Psr7\ServerRequest;
use Laminas\ServiceManager\ServiceManager;
use Mezzio\Application;
use Mezzio\MiddlewareFactory;
use Override;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;

use function dirname;
use function getenv;
use function json_decode;
use function json_encode;
use function putenv;

use const JSON_THROW_ON_ERROR;

/**
 * The whole application in-process: the real container, pipeline and routes, with the three things that would leave
 * the machine replaced (the network, the shared cache, Redis's replay cache). Nothing else is faked: the SDK's
 * verifier runs for real against {@see FakeIssuer}.
 */
abstract class AcceptanceTestCase extends TestCase
{
    protected const string AUDIENCE = 'https://api.acme.test';
    protected const string API_CLIENT_ID = 'acme-api-client';
    protected const string API_CLIENT_SECRET = 'not-a-real-secret';

    protected FakeIssuer $issuer;
    protected InMemoryExpenseReports $reports;
    protected FrozenClock $clock;
    protected RecordingLogger $log;
    private Application $app;

    /** @var array<string, string|false> the environment as the test found it */
    private array $environment = [];

    #[Override]
    protected function setUp(): void
    {
        $this->setEnvironment([
            'ACME_ENVIRONMENT' => 'production',
            'CLAVIA_ISSUER' => FakeIssuer::ISSUER,
            'CLAVIA_API_AUDIENCE' => self::AUDIENCE,
            'CLAVIA_API_URL' => self::AUDIENCE,
            'CLAVIA_API_CLIENT_ID' => self::API_CLIENT_ID,
            'CLAVIA_API_CLIENT_SECRET' => self::API_CLIENT_SECRET,
            // Set here, not inherited: inside the stack the container's own (`relationships`, Clavia's URLs) leak in.
            'ACME_AUTHORIZATION' => 'scopes',
            'CLAVIA_MANAGEMENT_URL' => FakeIssuer::MANAGEMENT,
            'CLAVIA_MANAGEMENT_AUDIENCE' => FakeIssuer::MANAGEMENT_AUDIENCE,
        ]);
        $this->issuer = new FakeIssuer();
        $this->reports = new InMemoryExpenseReports();
        $this->clock = new FrozenClock();
        $this->log = new RecordingLogger();

        $root = dirname(__DIR__, 2);
        $container = require $root . '/config/container.php';
        self::assertInstanceOf(ServiceManager::class, $container);
        $container->setAllowOverride(true);
        $container->setService(ClientInterface::class, $this->issuer);
        $container->setService(CacheInterface::class, new Psr16Cache(new ArrayAdapter()));
        $container->setService(ReplayCache::class, InMemoryReplayCache::forDevelopment());
        $container->setService(LoggerInterface::class, $this->log);
        // The reports live in Redis in production; here they live in memory, so the suite needs no service.
        $container->setService(ExpenseReportRepository::class, $this->reports);
        $container->setService(Clock::class, $this->clock);

        $app = $container->get(Application::class);
        self::assertInstanceOf(Application::class, $app);
        $factory = $container->get(MiddlewareFactory::class);
        self::assertInstanceOf(MiddlewareFactory::class, $factory);
        (require $root . '/config/pipeline.php')($app, $factory, $container);
        (require $root . '/config/routes.php')($app, $factory, $container);
        $this->app = $app;
    }

    #[Override]
    protected function tearDown(): void
    {
        foreach ($this->environment as $name => $previous) {
            putenv($previous === false ? $name : $name . '=' . $previous);
        }
        $this->environment = [];
    }

    /** @param array<string, string> $headers */
    protected function get(string $path, array $headers = []): ResponseInterface
    {
        return $this->app->handle(new ServerRequest('GET', self::AUDIENCE . $path, $headers));
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>|null $json a JSON body, or none
     */
    protected function post(string $path, array $headers = [], ?array $json = null): ResponseInterface
    {
        return $this->send('POST', $path, $headers, $json);
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>|null $json a JSON body, or none
     */
    protected function put(string $path, array $headers = [], ?array $json = null): ResponseInterface
    {
        return $this->send('PUT', $path, $headers, $json);
    }

    /** @param array<string, string> $headers */
    protected function delete(string $path, array $headers = []): ResponseInterface
    {
        return $this->send('DELETE', $path, $headers, null);
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>|null $json
     */
    private function send(string $method, string $path, array $headers, ?array $json): ResponseInterface
    {
        $body = $json === null ? null : json_encode($json, JSON_THROW_ON_ERROR);
        if ($body !== null) {
            $headers['Content-Type'] = 'application/json';
        }

        return $this->app->handle(new ServerRequest($method, self::AUDIENCE . $path, $headers, $body));
    }

    /** @return array<string, mixed> */
    protected static function body(ResponseInterface $response): array
    {
        $body = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($body);

        /** @var array<string, mixed> $body */
        return $body;
    }

    /** @param array<string, string> $variables */
    private function setEnvironment(array $variables): void
    {
        foreach ($variables as $name => $value) {
            $this->environment[$name] = getenv($name);
            putenv($name . '=' . $value);
        }
    }
}
