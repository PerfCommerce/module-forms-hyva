<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Cron;

use PerfCommerce\Forms\Model\Retention\Purger;
use Psr\Log\LoggerInterface;

/**
 * Nightly retention job (etc/crontab.xml).
 */
class PurgeSubmissions
{
    /**
     * @param Purger $purger
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly Purger $purger,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Delete expired submissions.
     *
     * @return void
     */
    public function execute(): void
    {
        $deleted = $this->purger->purge();
        if ($deleted > 0) {
            $this->logger->info(sprintf('PerfCommerce_Forms: deleted %d expired submission(s).', $deleted));
        }
    }
}
