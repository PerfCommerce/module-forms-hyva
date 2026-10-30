<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model;

use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Api\Data\FormSearchResultsInterface;
use PerfCommerce\Forms\Api\Data\FormSearchResultsInterfaceFactory;
use PerfCommerce\Forms\Api\FormRepositoryInterface;
use PerfCommerce\Forms\Model\Form\Validator;
use PerfCommerce\Forms\Model\ResourceModel\Form as FormResource;
use PerfCommerce\Forms\Model\ResourceModel\Form\CollectionFactory;

class FormRepository implements FormRepositoryInterface
{
    /**
     * @param FormResource $resource
     * @param FormFactory $formFactory
     * @param CollectionFactory $collectionFactory
     * @param FormSearchResultsInterfaceFactory $searchResultsFactory
     * @param CollectionProcessorInterface $collectionProcessor
     * @param Validator $validator
     */
    public function __construct(
        private readonly FormResource $resource,
        private readonly FormFactory $formFactory,
        private readonly CollectionFactory $collectionFactory,
        private readonly FormSearchResultsInterfaceFactory $searchResultsFactory,
        private readonly CollectionProcessorInterface $collectionProcessor,
        private readonly Validator $validator
    ) {
    }

    /**
     * @inheritDoc
     */
    public function save(FormInterface $form): FormInterface
    {
        if (!$form instanceof Form) {
            throw new CouldNotSaveException(__('Unsupported form implementation %1.', get_class($form)));
        }
        if ($form instanceof Form\CodeForm) {
            throw new CouldNotSaveException(__('Forms declared in code can\'t be saved.'));
        }
        $form->setIdentifier(strtolower(trim($form->getIdentifier())));
        // Normalise the fields to their JSON form (rows set as an array, positions renumbered).
        $form->setFields($form->getFields());

        $errors = $this->validator->validate($form);
        if ($errors) {
            $exception = new InputException();
            foreach ($errors as $error) {
                $exception->addError($error);
            }
            throw $exception;
        }

        try {
            $this->resource->save($form);
        } catch (AlreadyExistsException $e) {
            throw new CouldNotSaveException(__($e->getMessage()), $e);
        } catch (\Exception $e) {
            throw new CouldNotSaveException(__('Could not save the form: %1', $e->getMessage()), $e);
        }

        return $form;
    }

    /**
     * @inheritDoc
     */
    public function getById(int $formId): FormInterface
    {
        $form = $this->formFactory->create();
        $this->resource->load($form, $formId);
        if (!$form->getId()) {
            throw new NoSuchEntityException(__('The form with ID "%1" does not exist.', $formId));
        }

        return $form;
    }

    /**
     * @inheritDoc
     */
    public function getByIdentifier(string $identifier, int $storeId): FormInterface
    {
        $formId = $this->resource->lookupActiveIdByIdentifier(strtolower(trim($identifier)), $storeId);
        if ($formId === null) {
            throw new NoSuchEntityException(
                __('No active form with the identifier "%1" in store view %2.', $identifier, $storeId)
            );
        }

        return $this->getById($formId);
    }

    /**
     * @inheritDoc
     */
    public function getList(SearchCriteriaInterface $searchCriteria): FormSearchResultsInterface
    {
        $collection = $this->collectionFactory->create();
        $this->collectionProcessor->process($searchCriteria, $collection);

        $searchResults = $this->searchResultsFactory->create();
        $searchResults->setSearchCriteria($searchCriteria);
        /** @var FormInterface[] $items */
        $items = $collection->getItems();
        $searchResults->setItems($items);
        $searchResults->setTotalCount($collection->getSize());

        return $searchResults;
    }

    /**
     * @inheritDoc
     */
    public function delete(FormInterface $form): void
    {
        if (!$form instanceof Form) {
            throw new CouldNotDeleteException(__('Unsupported form implementation %1.', get_class($form)));
        }
        try {
            $this->resource->delete($form);
        } catch (\Exception $e) {
            throw new CouldNotDeleteException(__('Could not delete the form: %1', $e->getMessage()), $e);
        }
    }

    /**
     * @inheritDoc
     */
    public function deleteById(int $formId): void
    {
        $this->delete($this->getById($formId));
    }
}
