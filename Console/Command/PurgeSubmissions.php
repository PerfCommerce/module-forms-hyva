<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Console\Command;

use Magento\Framework\Console\Cli;
use PerfCommerce\Forms\Model\Config;
use PerfCommerce\Forms\Model\Retention\Purger;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * bin/magento perfcommerce:forms:purge-submissions [--days=N] — the retention job by hand.
 */
class PurgeSubmissions extends Command
{
    private const OPTION_DAYS = 'days';

    /**
     * @param Purger $purger
     * @param Config $config
     * @param string|null $name
     */
    public function __construct(
        private readonly Purger $purger,
        private readonly Config $config,
        ?string $name = null
    ) {
        parent::__construct($name);
    }

    /**
     * @inheritDoc
     */
    protected function configure()
    {
        $this->setName('perfcommerce:forms:purge-submissions')
            ->setDescription('Delete form submissions older than the retention period.')
            ->addOption(
                self::OPTION_DAYS,
                null,
                InputOption::VALUE_REQUIRED,
                'Days to keep (default: Stores > Configuration > PerfCommerce > Forms > Submissions)'
            );
        parent::configure();
    }

    /**
     * Purge and report.
     *
     * @param InputInterface $input
     * @param OutputInterface $output
     * @return int
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $option = $input->getOption(self::OPTION_DAYS);
        if ($option !== null && !ctype_digit((string) $option)) {
            $output->writeln('<error>--days must be a whole number.</error>');
            return Cli::RETURN_FAILURE;
        }
        $days = $option !== null ? (int) $option : $this->config->getRetentionDays();
        if ($days === 0) {
            $output->writeln('Retention is 0 days: submissions are kept forever, nothing deleted.');
            return Cli::RETURN_SUCCESS;
        }
        $deleted = $this->purger->purge($days);
        $output->writeln(sprintf('Deleted %d submission(s) older than %d day(s).', $deleted, $days));

        return Cli::RETURN_SUCCESS;
    }
}
