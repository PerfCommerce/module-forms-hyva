<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\ResourceModel\Submission;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use PerfCommerce\Forms\Api\Data\SubmissionInterface;
use PerfCommerce\Forms\Model\ResourceModel\Submission as SubmissionResource;
use PerfCommerce\Forms\Model\Submission;

class Collection extends AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = SubmissionInterface::SUBMISSION_ID;

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init(Submission::class, SubmissionResource::class);
    }
}
