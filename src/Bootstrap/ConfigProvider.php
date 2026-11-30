<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Bootstrap;

use Acme\Expenses\Adapter\Primary\Cli\ProvisionCommand;
use Acme\Expenses\Adapter\Primary\Http\Guards;
use Acme\Expenses\Adapter\Primary\Http\Handler\AuthorizationModelHandler;
use Acme\Expenses\Adapter\Primary\Http\Handler\HealthHandler;
use Acme\Expenses\Adapter\Primary\Http\Handler\MeHandler;
use Acme\Expenses\Adapter\Primary\Http\Handler\NotFoundHandler;
use Acme\Expenses\Adapter\Primary\Http\Middleware\ProblemErrors;
use Acme\Expenses\Adapter\Primary\Http\Shared\ReportDocument;
use Acme\Expenses\Adapter\Primary\Http\Shared\Responder;
use Acme\Expenses\Application\Identity\ReadMe;
use Acme\Expenses\Application\Port\ClaviaConfiguration;
use Acme\Expenses\Application\Port\People;
use Acme\Expenses\Application\Provisioning\Provision;
use Acme\Expenses\Bootstrap\Container\AnyAccessTokenGuardFactory;
use Acme\Expenses\Bootstrap\Container\CacheFactory;
use Acme\Expenses\Bootstrap\Container\ClaviaConfigurationFactory;
use Acme\Expenses\Bootstrap\Container\ConsoleFactory;
use Acme\Expenses\Bootstrap\Container\DiscoveryFactory;
use Acme\Expenses\Bootstrap\Container\AuthorizationModelHandlerFactory;
use Acme\Expenses\Bootstrap\Container\HealthHandlerFactory;
use Acme\Expenses\Bootstrap\Container\HttpClientFactory;
use Acme\Expenses\Bootstrap\Container\LoggerFactory;
use Acme\Expenses\Bootstrap\Container\ManagementClientFactory;
use Acme\Expenses\Bootstrap\Container\MeHandlerFactory;
use Acme\Expenses\Bootstrap\Container\NotFoundHandlerFactory;
use Acme\Expenses\Bootstrap\Container\PeopleFactory;
use Acme\Expenses\Bootstrap\Container\ProblemErrorsFactory;
use Acme\Expenses\Bootstrap\Container\ProtectedResourceMetadataFactory;
use Acme\Expenses\Bootstrap\Container\ProvisionCommandFactory;
use Acme\Expenses\Bootstrap\Container\ProvisionFactory;
use Acme\Expenses\Bootstrap\Container\ProvisioningSettingsFactory;
use Acme\Expenses\Bootstrap\Container\RedisFactory;
use Acme\Expenses\Bootstrap\Container\ReplayCacheFactory;
use Acme\Expenses\Bootstrap\Container\ReportDocumentFactory;
use Acme\Expenses\Bootstrap\Container\ResponderFactory;
use Acme\Expenses\Bootstrap\Container\SettingsFactory;
use Acme\Expenses\Bootstrap\Container\VerifierFactory;
use Acme\Expenses\Configuration\ProvisioningSettings;
use Acme\Expenses\Configuration\Settings;
use Clavia\Sdk\Api\ProtectedResourceMetadata;
use Clavia\Sdk\Api\Verifier;
use Clavia\Sdk\Discovery;
use Clavia\Sdk\Management\ManagementClient;
use Clavia\Sdk\ReplayCache;
use GuzzleHttp\Psr7\HttpFactory;
use Laminas\ServiceManager\Factory\InvokableFactory;
use Psr\Http\Client\ClientInterface;
use Acme\Expenses\Adapter\Primary\Http\Handler\ApproveReportHandler;
use Acme\Expenses\Adapter\Primary\Http\Handler\ChangeReportHandler;
use Acme\Expenses\Adapter\Primary\Http\Handler\DeleteReportHandler;
use Acme\Expenses\Adapter\Primary\Http\Handler\FileReportHandler;
use Acme\Expenses\Adapter\Primary\Http\Handler\ListReportsHandler;
use Acme\Expenses\Adapter\Primary\Http\Handler\ReadReportHandler;
use Acme\Expenses\Adapter\Primary\Http\Handler\RejectReportHandler;
use Acme\Expenses\Adapter\Primary\Http\Handler\SubmitReportHandler;
use Acme\Expenses\Adapter\Primary\Http\Middleware\ExpectedRefusals;
use Acme\Expenses\Adapter\Primary\Http\Middleware\LogRefusals;
use Acme\Expenses\Adapter\Secondary\System\SystemClock;
use Acme\Expenses\Adapter\Secondary\System\Urandom;
use Acme\Expenses\Application\Expenses\ChangeReport;
use Acme\Expenses\Application\Expenses\DeleteReport;
use Acme\Expenses\Application\Expenses\DecideReport;
use Acme\Expenses\Application\Expenses\FileReport;
use Acme\Expenses\Application\Expenses\ListReports;
use Acme\Expenses\Application\Expenses\ReadReport;
use Acme\Expenses\Application\Expenses\SubmitReport;
use Acme\Expenses\Adapter\Secondary\Authorization\AccessApi;
use Acme\Expenses\Application\Expenses\ReportAccess;
use Acme\Expenses\Bootstrap\Container\ApproveReportHandlerFactory;
use Acme\Expenses\Bootstrap\Container\ChangeReportFactory;
use Acme\Expenses\Bootstrap\Container\ChangeReportHandlerFactory;
use Acme\Expenses\Bootstrap\Container\DeleteReportFactory;
use Acme\Expenses\Bootstrap\Container\DeleteReportHandlerFactory;
use Acme\Expenses\Bootstrap\Container\DecideReportFactory;
use Acme\Expenses\Bootstrap\Container\ExpectedRefusalsFactory;
use Acme\Expenses\Bootstrap\Container\LogRefusalsFactory;
use Acme\Expenses\Bootstrap\Container\ExpenseReportsFactory;
use Acme\Expenses\Bootstrap\Container\FileReportFactory;
use Acme\Expenses\Bootstrap\Container\FileReportHandlerFactory;
use Acme\Expenses\Bootstrap\Container\ListReportsFactory;
use Acme\Expenses\Bootstrap\Container\ListReportsHandlerFactory;
use Acme\Expenses\Bootstrap\Container\ReadReportFactory;
use Acme\Expenses\Bootstrap\Container\ReadReportHandlerFactory;
use Acme\Expenses\Bootstrap\Container\RejectReportHandlerFactory;
use Acme\Expenses\Bootstrap\Container\ScopeGuardFactory;
use Acme\Expenses\Bootstrap\Container\SubmitReportFactory;
use Acme\Expenses\Bootstrap\Container\SubmitReportHandlerFactory;
use Acme\Expenses\Bootstrap\Container\AccessApiFactory;
use Acme\Expenses\Bootstrap\Container\ReportAccessFactory;
use Acme\Expenses\Domain\Expenses\ExpenseReportRepository;
use Acme\Expenses\Domain\Shared\Clock;
use Acme\Expenses\Domain\Shared\RandomSource;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
use Redis;
use Symfony\Component\Console\Application as Console;

/**
 * The composition root: every service is one factory class in `Bootstrap\Container`, with no closure, no autowiring
 * and no service location in the rest of `src/`.
 */
final class ConfigProvider
{
    /** The console's commands, by name; each is built when it is run. */
    public const array CONSOLE_COMMANDS = ['acme:provision' => ProvisionCommand::class];

    /** @return array<string, mixed> */
    public function __invoke(): array
    {
        return ['dependencies' => ['factories' => [
            Settings::class => SettingsFactory::class,
            ProvisioningSettings::class => ProvisioningSettingsFactory::class,
            LoggerInterface::class => LoggerFactory::class,
            ClientInterface::class => HttpClientFactory::class,
            HttpFactory::class => InvokableFactory::class,
            Redis::class => RedisFactory::class,
            CacheInterface::class => CacheFactory::class,
            ReplayCache::class => ReplayCacheFactory::class,
            Discovery::class => DiscoveryFactory::class,
            Verifier::class => VerifierFactory::class,
            ProtectedResourceMetadata::class => ProtectedResourceMetadataFactory::class,
            Guards::ANY_ACCESS_TOKEN => AnyAccessTokenGuardFactory::class,
            Responder::class => ResponderFactory::class,
            People::class => PeopleFactory::class,
            ReportDocument::class => ReportDocumentFactory::class,
            ProblemErrors::class => ProblemErrorsFactory::class,
            NotFoundHandler::class => NotFoundHandlerFactory::class,
            HealthHandler::class => HealthHandlerFactory::class,
            AuthorizationModelHandler::class => AuthorizationModelHandlerFactory::class,
            ReadMe::class => InvokableFactory::class,
            MeHandler::class => MeHandlerFactory::class,
            SystemClock::class => InvokableFactory::class,
            Urandom::class => InvokableFactory::class,
            ExpenseReportRepository::class => ExpenseReportsFactory::class,
            ReportAccess::class => ReportAccessFactory::class,
            AccessApi::class => AccessApiFactory::class,
            ListReports::class => ListReportsFactory::class,
            ReadReport::class => ReadReportFactory::class,
            FileReport::class => FileReportFactory::class,
            ChangeReport::class => ChangeReportFactory::class,
            DeleteReport::class => DeleteReportFactory::class,
            SubmitReport::class => SubmitReportFactory::class,
            DecideReport::class => DecideReportFactory::class,
            ListReportsHandler::class => ListReportsHandlerFactory::class,
            ReadReportHandler::class => ReadReportHandlerFactory::class,
            FileReportHandler::class => FileReportHandlerFactory::class,
            ChangeReportHandler::class => ChangeReportHandlerFactory::class,
            DeleteReportHandler::class => DeleteReportHandlerFactory::class,
            SubmitReportHandler::class => SubmitReportHandlerFactory::class,
            ApproveReportHandler::class => ApproveReportHandlerFactory::class,
            RejectReportHandler::class => RejectReportHandlerFactory::class,
            ExpectedRefusals::class => ExpectedRefusalsFactory::class,
            LogRefusals::class => LogRefusalsFactory::class,
            Guards::READ_EXPENSES => ScopeGuardFactory::class,
            Guards::WRITE_EXPENSES => ScopeGuardFactory::class,
            Guards::APPROVE_EXPENSES => ScopeGuardFactory::class,
            ManagementClient::class => ManagementClientFactory::class,
            ClaviaConfiguration::class => ClaviaConfigurationFactory::class,
            Provision::class => ProvisionFactory::class,
            ProvisionCommand::class => ProvisionCommandFactory::class,
            Console::class => ConsoleFactory::class,
        ], 'aliases' => [
            // The ports the application is handed, and the adapters that answer them.
            Clock::class => SystemClock::class,
            RandomSource::class => Urandom::class,
        ]]];
    }
}
