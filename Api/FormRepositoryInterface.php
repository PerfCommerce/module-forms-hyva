<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Api;

use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Api\Data\FormSearchResultsInterface;

interface FormRepositoryInterface
{
    /**
     * Validate and save. The identifier is trimmed and lowercased.
     *
     * @param FormInterface $form
     * @return FormInterface
     * @throws InputException Invalid values (all errors at once)
     * @throws CouldNotSaveException E.g. the identifier is already used in one of the store views
     */
    public function save(FormInterface $form): FormInterface;

    /**
     * Get by ID.
     *
     * @param int $formId
     * @return FormInterface
     * @throws NoSuchEntityException
     */
    public function getById(int $formId): FormInterface;

    /**
     * The active form with this identifier for a store view.
     *
     * A form assigned to the store view itself wins over one assigned to "All Store Views".
     *
     * @param string $identifier
     * @param int $storeId
     * @return FormInterface
     * @throws NoSuchEntityException
     */
    public function getByIdentifier(string $identifier, int $storeId): FormInterface;

    /**
     * Supports a "store_id" filter (store views, "All Store Views" included).
     *
     * @param SearchCriteriaInterface $searchCriteria
     * @return FormSearchResultsInterface
     */
    public function getList(SearchCriteriaInterface $searchCriteria): FormSearchResultsInterface;

    /**
     * Delete. Submissions of the form are kept (DECISIONS D15).
     *
     * @param FormInterface $form
     * @return void
     * @throws CouldNotDeleteException
     */
    public function delete(FormInterface $form): void;

    /**
     * Delete by ID.
     *
     * @param int $formId
     * @return void
     * @throws NoSuchEntityException
     * @throws CouldNotDeleteException
     */
    public function deleteById(int $formId): void;
}
