<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Api\SearchCriteria\CollectionProcessor\FilterProcessor;

use Magento\Framework\Api\Filter;
use Magento\Framework\Api\SearchCriteria\CollectionProcessor\FilterProcessor\CustomFilterInterface;
use Magento\Framework\Data\Collection\AbstractDb;
use PerfCommerce\Forms\Model\ResourceModel\Form\Collection;

/**
 * "store_id" search criteria filter: forms visible in the store view(s), "All Store Views" included.
 */
class FormStoreFilter implements CustomFilterInterface
{
    /**
     * Apply the filter.
     *
     * @param Filter $filter
     * @param AbstractDb $collection
     * @return bool
     */
    public function apply(Filter $filter, AbstractDb $collection)
    {
        if (!$collection instanceof Collection) {
            return false;
        }
        // The value is "1,2" for an "in" condition from the REST API, or an array when set in code.
        $storeIds = explode(',', implode(',', (array) $filter->getValue()));
        $collection->addStoreFilter(array_map('intval', $storeIds));

        return true;
    }
}
