<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

interface FormSearchResultsInterface extends SearchResultsInterface
{
    /**
     * Get the items.
     *
     * @return FormInterface[]
     */
    public function getItems();

    /**
     * Set the items.
     *
     * @param FormInterface[] $items
     * @return $this
     */
    public function setItems(array $items);
}
