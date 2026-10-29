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
use Magento\Framework\Exception\NoSuchEntityException;
use PerfCommerce\Forms\Api\Data\SubmissionInterface;
use PerfCommerce\Forms\Api\Data\SubmissionSearchResultsInterface;

interface SubmissionRepositoryInterface
{
    /**
     * Save.
     *
     * @param SubmissionInterface $submission
     * @return SubmissionInterface
     * @throws CouldNotSaveException
     */
    public function save(SubmissionInterface $submission): SubmissionInterface;

    /**
     * Get by ID.
     *
     * @param int $submissionId
     * @return SubmissionInterface
     * @throws NoSuchEntityException
     */
    public function getById(int $submissionId): SubmissionInterface;

    /**
     * Search (filters: form_id, form_identifier, store_id, status, created_at).
     *
     * @param SearchCriteriaInterface $searchCriteria
     * @return SubmissionSearchResultsInterface
     */
    public function getList(SearchCriteriaInterface $searchCriteria): SubmissionSearchResultsInterface;

    /**
     * Delete.
     *
     * @param SubmissionInterface $submission
     * @return void
     * @throws CouldNotDeleteException
     */
    public function delete(SubmissionInterface $submission): void;

    /**
     * Delete submissions created before a time, in batches; returns how many were deleted.
     *
     * @param \DateTimeInterface $before
     * @return int
     */
    public function deleteOlderThan(\DateTimeInterface $before): int;
}
