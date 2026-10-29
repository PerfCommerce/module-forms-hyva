<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\ResourceModel\Form;

use Magento\Framework\Data\Collection\Db\FetchStrategyInterface;
use Magento\Framework\Data\Collection\EntityFactoryInterface;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use PerfCommerce\Base\Model\ResourceModel\StoreRelation;
use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Model\Form;
use PerfCommerce\Forms\Model\ResourceModel\Form as FormResource;
use Psr\Log\LoggerInterface;

class Collection extends AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = FormInterface::FORM_ID;

    /**
     * @param EntityFactoryInterface $entityFactory
     * @param LoggerInterface $logger
     * @param FetchStrategyInterface $fetchStrategy
     * @param ManagerInterface $eventManager
     * @param StoreRelation $storeRelation
     * @param AdapterInterface|null $connection
     * @param AbstractDb|null $resource
     */
    public function __construct(
        EntityFactoryInterface $entityFactory,
        LoggerInterface $logger,
        FetchStrategyInterface $fetchStrategy,
        ManagerInterface $eventManager,
        private readonly StoreRelation $storeRelation,
        ?AdapterInterface $connection = null,
        ?AbstractDb $resource = null
    ) {
        parent::__construct($entityFactory, $logger, $fetchStrategy, $eventManager, $connection, $resource);
    }

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init(Form::class, FormResource::class);
    }

    /**
     * Only forms visible in the store view(s), "All Store Views" included.
     *
     * @param int|int[] $storeIds
     * @return $this
     */
    public function addStoreFilter(int|array $storeIds): self
    {
        $this->storeRelation->addStoreFilter(
            $this->getSelect(),
            $this->getTable(FormResource::STORE_TABLE),
            FormInterface::FORM_ID,
            'main_table.' . FormInterface::FORM_ID,
            $storeIds
        );

        return $this;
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
