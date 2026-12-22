<?php

declare(strict_types=1);

namespace Printed\Bundle\Queue\Command;

use Printed\Bundle\Queue\Service\RabbitMqVhostExistenceEnsurer;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use RabbitMq;

/**
 * {@inheritdoc}
 */
#[AsCommand(
    name: 'queue:ensure-vhost-exists',
    description: 'Ensures, that a rabbitmq\'s vhost exists, and that rabbitmq\'s user can manage it',
)]
class EnsureVhostExistsCommand extends Command
{
    public function __construct(
        private readonly RabbitMqVhostExistenceEnsurer $rabbitMqVhostExistenceEnsurer,
    ) {
        parent::__construct();
    }

    /**
     * {@inheritdoc}
     */
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($output->getVerbosity() === OutputInterface::VERBOSITY_NORMAL) {
            $output->setVerbosity(OutputInterface::VERBOSITY_VERY_VERBOSE);
        }

        $this->rabbitMqVhostExistenceEnsurer->ensure();

        return static::SUCCESS;
    }

}
