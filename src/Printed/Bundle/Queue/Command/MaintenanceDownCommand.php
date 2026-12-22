<?php

declare(strict_types=1);

namespace Printed\Bundle\Queue\Command;

use Printed\Bundle\Queue\Service\QueueMaintenance;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * {@inheritdoc}
 */
#[AsCommand(
    name: 'queue:maintenance:down',
    description: 'Disable the maintenance mode for the queue',
    help: 'Maintenance mode tells all queue works to complete the first job and stop',
)]
class MaintenanceDownCommand extends Command
{
    public function __construct(private readonly QueueMaintenance $queueMaintenance)
    {
        parent::__construct();
    }

    /**
     * {@inheritdoc}
     */
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln('<info>Disabling maintenance mode</info>');

        $this->queueMaintenance->disable();

        return static::SUCCESS;
    }
}
