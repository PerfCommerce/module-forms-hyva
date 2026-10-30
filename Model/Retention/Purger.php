<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Retention;

use PerfCommerce\Forms\Api\SubmissionRepositoryInterface;
use PerfCommerce\Forms\Model\Config;

/**
 * Deletes submissions older than the retention period (GDPR), used by the nightly cron job and the CLI command.
 */
class Purger
{
    /**
     * @param Config $config
     * @param SubmissionRepositoryInterface $submissionRepository
     */
    public function __construct(
        private readonly Config $config,
        private readonly SubmissionRepositoryInterface $submissionRepository
    ) {
    }

    /**
     * Delete submissions created more than $days days ago (default: the configured period; 0 keeps everything).
     *
     * @param int|null $days
     * @param \DateTimeImmutable|null $now
     * @return int Deleted submissions
     */
    public function purge(?int $days = null, ?\DateTimeImmutable $now = null): int
    {
        $days ??= $this->config->getRetentionDays();
        if ($days <= 0) {
            return 0;
        }
        $now ??= new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        return $this->submissionRepository->deleteOlderThan($now->modify(sprintf('-%d days', $days)));
    }
}
