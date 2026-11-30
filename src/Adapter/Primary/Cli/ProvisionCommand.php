<?php

/**
 * This file is part of clavia-auth/clavia-acme-demo-api, the Acme Expenses demo API for Clavia.
 *
 * @license   BSD-3-Clause — see the LICENSE file distributed with this source code.
 * @copyright Copyright (c) 2026 Phayne Limited. (https://phayne.io)
 */

declare(strict_types=1);

namespace Acme\Expenses\Adapter\Primary\Cli;

use Acme\Expenses\Application\Provisioning\AcmeBlueprint;
use Acme\Expenses\Application\Provisioning\AuthorizationBlueprint;
use Acme\Expenses\Application\Provisioning\Outcome;
use Acme\Expenses\Application\Provisioning\ProvisioningReport;
use Acme\Expenses\Application\Provisioning\ClientKind;
use Acme\Expenses\Application\Provisioning\Provision;
use Acme\Expenses\Application\Provisioning\Resource;
use Acme\Expenses\Configuration\Authorization;
use Acme\Expenses\Configuration\ProvisioningSettings;
use Clavia\Sdk\Management\ManagementError;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

use function count;
use function sprintf;

/**
 * `bin/acme acme:provision`: brings Clavia to the demo's configuration (docs/configuration.md). The secrets of the
 * clients it makes are written to the credentials file and never printed.
 */
#[AsCommand(name: 'acme:provision', description: 'Configure Clavia for the demo: the API, its roles and its clients')]
final class ProvisionCommand extends Command
{
    /** The API's own client, read by its container (compose) and by nothing else. */
    public const string API_CREDENTIALS = 'api.env';

    /** The web application's client, for the Next.js application's own .env.local. */
    public const string APP_CREDENTIALS = 'app.env';

    /**
     * Whether the run left the model in force at Clavia, which is what the API decides by. Relationships still to
     * write are not a reason to decide from the scopes: they are this run's to finish or the next one's.
     */
    private static function authorization(ProvisioningReport $report): Authorization
    {
        foreach ($report->items as $item) {
            if ($item->resource === Resource::Authorization && $item->name === Provision::NO_ENGINE) {
                return Authorization::Scopes;
            }
        }

        return Authorization::Relationships;
    }

    /** What the run did not finish, said once, where somebody running it will read it. */
    private static function waiting(ProvisioningReport $report, OutputInterface $output): void
    {
        foreach ($report->items as $item) {
            if ($item->resource === Resource::Authorization && $item->outcome === Outcome::Skipped) {
                $output->writeln(sprintf('<comment>Not done yet: %s.</comment>', $item->name));
            }
        }
    }

    public function __construct(private readonly Provision $provision, private readonly ProvisioningSettings $settings)
    {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->addOption(
            'rotate-secrets',
            null,
            InputOption::VALUE_NONE,
            'Give the clients that already exist a new secret',
        );
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $blueprint = AcmeBlueprint::forHosts(
            $this->settings->apiAudience,
            $this->settings->appUrl,
            AuthorizationBlueprint::fromFile($this->settings->authorizationModel),
        );
        try {
            $report = ($this->provision)($blueprint, (bool) $input->getOption('rotate-secrets'));
        } catch (ManagementError $refusal) {
            // Clavia says what it refused and where (RFC 9457, never the value sent). Printing it here is the
            // difference between "the Management API answered 400" and knowing which field to fix.
            $output->writeln(sprintf('<error>Clavia refused the run (%d).</error>', $refusal->status ?? 0));
            $output->writeln('  ' . $refusal->title . ($refusal->detail === null ? '' : ': ' . $refusal->detail));
            foreach ($refusal->errors as $error) {
                $output->writeln(sprintf('  %s %s', $error->pointer ?? $error->parameter ?? '-', $error->detail));
            }

            return Command::FAILURE;
        }

        $kinds = [];
        foreach ($blueprint->clients as $client) {
            $kinds[$client->name] = $client->kind;
        }

        /** @var array<string, array<string, string>> the credentials to write, by file */
        $credentials = [];
        foreach ($report->items as $item) {
            $output->writeln(sprintf(
                '%-8s %-24s %s  %s',
                $item->resource->value,
                $item->name,
                $item->id,
                $item->outcome->value,
            ));
            if ($item->resource !== Resource::Client || $item->secret === null) {
                continue;
            }
            // One file per client: the API's container reads its own and never sees the application's secret.
            $machine = ($kinds[$item->name] ?? null) === ClientKind::Machine;
            $file = $machine ? self::API_CREDENTIALS : self::APP_CREDENTIALS;
            $prefix = $machine ? 'CLAVIA_API_CLIENT' : 'CLAVIA_CLIENT';
            $credentials[$file][$prefix . '_ID'] = $item->id;
            $credentials[$file][$prefix . '_SECRET'] = $item->secret;
        }

        // Which way the API decides, written where compose reads it: `relationships` once the model is in force
        // at Clavia, `scopes` on a Clavia that names no OpenFGA. Nothing to copy by hand either way.
        $credentials[self::API_CREDENTIALS]['ACME_AUTHORIZATION'] = self::authorization($report)->value;
        self::waiting($report, $output);

        foreach ($credentials as $file => $values) {
            $path = $this->settings->credentialsDirectory . '/' . $file;
            CredentialsFile::write($path, $values);
            $output->writeln(sprintf("\n%d credentials written to %s (never printed).", count($values), $path));
        }

        return Command::SUCCESS;
    }
}
