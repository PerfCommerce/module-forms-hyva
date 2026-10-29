<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\ResourceModel;

use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;
use Magento\Framework\Model\ResourceModel\Db\Context;
use PerfCommerce\Base\Model\ResourceModel\StoreRelation;
use PerfCommerce\Forms\Api\Data\FormInterface;

class Form extends AbstractDb
{
    public const MAIN_TABLE = 'perfcommerce_form';
    public const STORE_TABLE = 'perfcommerce_form_store';

    /**
     * @param Context $context
     * @param StoreRelation $storeRelation
     * @param string|null $connectionName
     */
    public function __construct(
        Context $context,
        private readonly StoreRelation $storeRelation,
        ?string $connectionName = null
    ) {
        parent::__construct($context, $connectionName);
    }

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init(self::MAIN_TABLE, FormInterface::FORM_ID);
    }

    /**
     * Enforce "identifier unique per store view" (runs inside the save transaction).
     *
     * @param AbstractModel $object
     * @return $this
     * @throws AlreadyExistsException
     */
    protected function _beforeSave(AbstractModel $object)
    {
        $storeIds = $object->hasData(FormInterface::STORE_IDS)
            ? $this->storeRelation->normalize((array) $object->getData(FormInterface::STORE_IDS))
            : $this->storeRelation->normalize($this->lookupStoreIds((int) $object->getId()));
        $excludeId = $object->getId() ? (int) $object->getId() : null;
        $identifier = (string) $object->getData(FormInterface::IDENTIFIER);

        if ($this->findConflictingFormId($identifier, $storeIds, $excludeId) !== null) {
            throw new AlreadyExistsException(
                __('A form with the identifier "%1" already exists in one of the selected store views.', $identifier)
            );
        }

        return parent::_beforeSave($object);
    }

    /**
     * Save the store views.
     *
     * @param AbstractModel $object
     * @return $this
     */
    protected function _afterSave(AbstractModel $object)
    {
        if ($object->hasData(FormInterface::STORE_IDS)) {
            $this->storeRelation->save(
                $this->getTable(self::STORE_TABLE),
                $this->getIdFieldName(),
                (int) $object->getId(),
                (array) $object->getData(FormInterface::STORE_IDS)
            );
            $object->setData(FormInterface::STORE_IDS, $this->lookupStoreIds((int) $object->getId()));
        }

        return parent::_afterSave($object);
    }

    /**
     * Load the store views.
     *
     * @param AbstractModel $object
     * @return $this
     */
    protected function _afterLoad(AbstractModel $object)
    {
        if ($object->getId()) {
            $object->setData(FormInterface::STORE_IDS, $this->lookupStoreIds((int) $object->getId()));
        }

        return parent::_afterLoad($object);
    }

    /**
     * Store view IDs of a form.
     *
     * @param int $formId
     * @return int[]
     */
    public function lookupStoreIds(int $formId): array
    {
        return $this->storeRelation->load($this->getTable(self::STORE_TABLE), $this->getIdFieldName(), $formId);
    }

    /**
     * ID of another form with the same identifier in one of the store IDs, or null.
     *
     * Store IDs match exactly: "All Store Views" (0) only conflicts with 0. Locks the matching index range
     * (SELECT … FOR UPDATE), so inside a transaction a concurrent save of the same identifier waits instead of passing.
     *
     * @param string $identifier
     * @param int[] $storeIds
     * @param int|null $excludeFormId
     * @return int|null
     */
    public function findConflictingFormId(string $identifier, array $storeIds, ?int $excludeFormId): ?int
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from(['f' => $this->getMainTable()], [FormInterface::FORM_ID])
            ->join(['s' => $this->getTable(self::STORE_TABLE)], 's.form_id = f.form_id', [])
            ->where('f.identifier = ?', $identifier)
            ->where('s.store_id IN (?)', $storeIds ?: [StoreRelation::ALL_STORE_VIEWS])
            ->limit(1)
            ->forUpdate(true);
        if ($excludeFormId !== null) {
            $select->where('f.form_id <> ?', $excludeFormId);
        }
        $id = $connection->fetchOne($select);

        return $id ? (int) $id : null;
    }

    /**
     * ID of the active form with this identifier for a store view, or null.
     *
     * A form assigned to the store view itself wins over one assigned to "All Store Views". Served by the
     * (identifier, is_active) index and the link table's primary key.
     *
     * @param string $identifier
     * @param int $storeId
     * @return int|null
     */
    public function lookupActiveIdByIdentifier(string $identifier, int $storeId): ?int
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from(['f' => $this->getMainTable()], [FormInterface::FORM_ID])
            ->join(['s' => $this->getTable(self::STORE_TABLE)], 's.form_id = f.form_id', [])
            ->where('f.identifier = ?', $identifier)
            ->where('f.is_active = ?', 1)
            ->where('s.store_id IN (?)', array_values(array_unique([$storeId, StoreRelation::ALL_STORE_VIEWS])))
            ->order('s.store_id DESC')
            ->limit(1);
        $id = $connection->fetchOne($select);

        return $id ? (int) $id : null;
    }
}
