<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Console;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use VeraTag\Bolt\Domain\IntegrationError;
use VeraTag\Bolt\Persistence\MigrationRunner;

#[AsCommand(name: 'veratag:migrate', description: 'Apply the extension database schema.')]
final class MigrateCommand extends Command
{
    public function __construct(private readonly MigrationRunner $migration)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $previous = $this->migration->currentVersion();
            $version = $this->migration->migrate();
            $output->writeln('schema=' . $version . ($previous === $version ? ' unchanged' : ''));
            return Command::SUCCESS;
        } catch (IntegrationError $error) {
            $output->writeln($error->getMessage());
            return Command::FAILURE;
        }
    }
}
