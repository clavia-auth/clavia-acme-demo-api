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
use Acme\Expenses\Application\Provisioning\ClientKind;
use Acme\Expenses\Application\Provisioning\Provision;
use Acme\Expenses\Application\Provisioning\Resource;
use Acme\Expenses\Configuration\ProvisioningSettings;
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
        $blueprint = AcmeBlueprint::forHosts($this->settings->apiAudience, $this->settings->appUrl);
        $report = ($this->provision)($blueprint, (bool) $input->getOption('rotate-secrets'));

        $kinds = [];
        foreach ($blueprint->clients as $client) {
            $kinds[$client->name] = $client->kind;
        }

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
            $prefix = ($kinds[$item->name] ?? null) === ClientKind::Machine ? 'CLAVIA_API_CLIENT' : 'CLAVIA_CLIENT';
            $credentials[$prefix . '_ID'] = $item->id;
            $credentials[$prefix . '_SECRET'] = $item->secret;
        }

        if ($credentials !== []) {
            CredentialsFile::write($this->settings->credentialsFile, $credentials);
            $output->writeln(sprintf(
                "\n%d credentials written to %s (never printed).",
                count($credentials),
                $this->settings->credentialsFile,
            ));
        }

        return Command::SUCCESS;
    }
}
