<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\ResourceModel\Form\Grid;

use Magento\Framework\Data\Collection\Db\FetchStrategyInterface as FetchStrategy;
use Magento\Framework\Data\Collection\EntityFactoryInterface as EntityFactory;
use Magento\Framework\Event\ManagerInterface as EventManager;
use Magento\Framework\View\Element\UiComponent\DataProvider\SearchResult;
use PerfCommerce\Base\Model\ResourceModel\StoreRelation;
use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Model\ResourceModel\Form as FormResource;
use Psr\Log\LoggerInterface as Logger;

/**
 * Admin grid collection: attaches store IDs and supports the "store_id" filter.
 */
class Collection extends SearchResult
{
    /**
     * @param EntityFactory $entityFactory
     * @param Logger $logger
     * @param FetchStrategy $fetchStrategy
     * @param EventManager $eventManager
     * @param StoreRelation $storeRelation
     * @param string $mainTable
     * @param string $resourceModel
     */
    public function __construct(
        EntityFactory $entityFactory,
        Logger $logger,
        FetchStrategy $fetchStrategy,
        EventManager $eventManager,
        private readonly StoreRelation $storeRelation,
        $mainTable = FormResource::MAIN_TABLE,
        $resourceModel = FormResource::class
    ) {
        parent::__construct($entityFactory, $logger, $fetchStrategy, $eventManager, $mainTable, $resourceModel);
    }

    /**
     * Filter; "store_id" goes through the store link table.
     *
     * @param string|string[] $field
     * @param mixed $condition
     * @return $this
     */
    public function addFieldToFilter($field, $condition = null)
    {
        if ($field === 'store_id') {
            $value = is_array($condition) ? ($condition['eq'] ?? $condition['in'] ?? reset($condition)) : $condition;
            $this->storeRelation->addStoreFilter(
                $this->getSelect(),
                $this->getTable(FormResource::STORE_TABLE),
                FormInterface::FORM_ID,
                'main_table.' . FormInterface::FORM_ID,
                array_map('intval', (array) $value)
            );
            return $this;
        }

        return parent::addFieldToFilter($field, $condition);
    }

    /**
     * @inheritDoc
     */
    protected function _afterLoad()
    {
        $this->storeRelation->attachToItems(
            $this->getItems(),
            $this->getTable(FormResource::STORE_TABLE),
            FormInterface::FORM_ID
        );

        return parent::_afterLoad();
    }
}
