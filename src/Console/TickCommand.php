<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Console;

use DateTimeImmutable;
use DateTimeZone;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use VeraTag\Bolt\Domain\IntegrationError;
use VeraTag\Bolt\Sync\DueJob;

#[AsCommand(name: 'veratag:tick', description: 'Run due disclosure synchronization.')]
final class TickCommand extends Command
{
    public function __construct(private readonly DueJob $job)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $result = $this->job->tick(new DateTimeImmutable('now', new DateTimeZone('UTC')));
            $output->writeln('heartbeat recorded; ' . $result);
            return $result === 'pull-failed' ? Command::FAILURE : Command::SUCCESS;
        } catch (IntegrationError $error) {
            $output->writeln($error->getMessage());
            return $error->errorCode === 'veratag_writer_busy' ? Command::SUCCESS : Command::FAILURE;
        }
    }
}
