<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Ui\DataProvider\Form;

use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Ui\DataProvider\Modifier\PoolInterface;
use Magento\Ui\DataProvider\ModifierPoolDataProvider;
use PerfCommerce\Forms\Api\Data\FieldType;
use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Controller\Adminhtml\Form\Save;
use PerfCommerce\Forms\Model\Form;
use PerfCommerce\Forms\Model\Form\Field;
use PerfCommerce\Forms\Model\Form\FieldList;
use PerfCommerce\Forms\Model\ResourceModel\Form\Collection;
use PerfCommerce\Forms\Model\ResourceModel\Form\CollectionFactory;

/**
 * Data of the form builder: stored form, the posted values after a failed save, or starter fields for a new form.
 */
class FormDataProvider extends ModifierPoolDataProvider
{
    /**
     * @var Collection
     */
    protected $collection;

    /**
     * @var array<int|string, array<string,mixed>>|null
     */
    private ?array $loadedData = null;

    /**
     * @param string $name
     * @param string $primaryFieldName
     * @param string $requestFieldName
     * @param CollectionFactory $collectionFactory
     * @param DataPersistorInterface $dataPersistor
     * @param FormFormData $formData
     * @param array<string,mixed> $meta
     * @param array<string,mixed> $data
     * @param PoolInterface|null $modifierPool
     */
    public function __construct(
        $name,
        $primaryFieldName,
        $requestFieldName,
        CollectionFactory $collectionFactory,
        private readonly DataPersistorInterface $dataPersistor,
        private readonly FormFormData $formData,
        array $meta = [],
        array $data = [],
        private readonly ?PoolInterface $modifierPool = null
    ) {
        $this->collection = $collectionFactory->create();
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data, $modifierPool);
    }

    /**
     * Form data keyed by form ID ('' for a new form).
     *
     * @return array<int|string, array<string,mixed>>
     */
    public function getData()
    {
        if ($this->loadedData !== null) {
            return $this->loadedData;
        }
        $this->loadedData = [];
        /** @var Form $form */
        foreach ($this->collection->getItems() as $form) {
            $data = $form->getData();
            $data[FormInterface::STORE_IDS] = array_map('strval', $form->getStoreIds());
            $data[FormFormData::FIELDS] = $this->formData->fieldRows($form->getFields());
            $this->loadedData[(int) $form->getId()] = $data;
        }

        $persisted = $this->dataPersistor->get(Save::DATA_PERSISTOR_KEY);
        if (is_array($persisted) && $persisted) {
            $formId = (int) ($persisted[FormInterface::FORM_ID] ?? 0);
            $this->loadedData[$formId ?: ''] = $this->persistedFormData($persisted);
            $this->dataPersistor->clear(Save::DATA_PERSISTOR_KEY);
        } elseif (!$this->loadedData) {
            $this->loadedData[''] = [FormFormData::FIELDS => $this->formData->fieldRows($this->starterFields())];
        }

        foreach ($this->modifierPool?->getModifiersInstances() ?? [] as $modifier) {
            $this->loadedData = $modifier->modifyData($this->loadedData);
        }

        return $this->loadedData;
    }

    /**
     * Posted values in the shape the form expects (rows rebuilt through the field list).
     *
     * @param array<string,mixed> $post
     * @return array<string,mixed>
     */
    private function persistedFormData(array $post): array
    {
        if (isset($post[FormInterface::STORE_IDS])) {
            $post[FormInterface::STORE_IDS] = array_map('strval', (array) $post[FormInterface::STORE_IDS]);
        }
        $rows = isset($post[FormFormData::FIELDS]) && is_array($post[FormFormData::FIELDS])
            ? $post[FormFormData::FIELDS]
            : [];
        $post[FormFormData::FIELDS] = $this->formData->fieldRows($this->formData->toFieldList($rows));

        return $post;
    }

    /**
     * A new form starts with name, email and message fields.
     *
     * @return FieldList
     */
    private function starterFields(): FieldList
    {
        return new FieldList([
            new Field('name', (string) __('Name'), FieldType::Text->value, true, allowPrefill: true),
            new Field('email', (string) __('Email'), FieldType::Email->value, true, position: 1, allowPrefill: true),
            new Field('message', (string) __('Message'), FieldType::Textarea->value, true, position: 2),
        ]);
    }
}
