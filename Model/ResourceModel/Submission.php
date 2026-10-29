<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;
use PerfCommerce\Forms\Api\Data\SubmissionInterface;

class Submission extends AbstractDb
{
    public const MAIN_TABLE = 'perfcommerce_form_submission';
    public const DELETE_BATCH_SIZE = 1000;

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init(self::MAIN_TABLE, SubmissionInterface::SUBMISSION_ID);
    }

    /**
     * Delete submissions created before a time (UTC), in batches of DELETE_BATCH_SIZE so no long lock is held.
     *
     * Served by the created_at index: DELETE … WHERE created_at < ? ORDER BY created_at LIMIT n.
     *
     * @param string $before UTC "Y-m-d H:i:s"
     * @return int Deleted rows
     */
    public function deleteCreatedBefore(string $before): int
    {
        $connection = $this->getConnection();
        $total = 0;
        do {
            $ids = $connection->fetchCol(
                $connection->select()
                    ->from($this->getMainTable(), [SubmissionInterface::SUBMISSION_ID])
                    ->where('created_at < ?', $before)
                    ->order('created_at ASC')
                    ->limit(self::DELETE_BATCH_SIZE)
            );
            if ($ids) {
                $total += $connection->delete(
                    $this->getMainTable(),
                    [SubmissionInterface::SUBMISSION_ID . ' IN (?)' => $ids]
                );
            }
        } while (count($ids) === self::DELETE_BATCH_SIZE);

        return $total;
    }
}
