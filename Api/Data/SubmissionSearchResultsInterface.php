<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

interface SubmissionSearchResultsInterface extends SearchResultsInterface
{
    /**
     * Get the items.
     *
     * @return SubmissionInterface[]
     */
    public function getItems();

    /**
     * Set the items.
     *
     * @param SubmissionInterface[] $items
     * @return $this
     */
    public function setItems(array $items);
}
