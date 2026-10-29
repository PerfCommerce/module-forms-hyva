<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model;

use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use PerfCommerce\Forms\Api\Data\SubmissionInterface;
use PerfCommerce\Forms\Api\Data\SubmissionSearchResultsInterface;
use PerfCommerce\Forms\Api\Data\SubmissionSearchResultsInterfaceFactory;
use PerfCommerce\Forms\Api\SubmissionRepositoryInterface;
use PerfCommerce\Forms\Model\ResourceModel\Submission as SubmissionResource;
use PerfCommerce\Forms\Model\ResourceModel\Submission\CollectionFactory;

class SubmissionRepository implements SubmissionRepositoryInterface
{
    /**
     * @param SubmissionResource $resource
     * @param SubmissionFactory $submissionFactory
     * @param CollectionFactory $collectionFactory
     * @param SubmissionSearchResultsInterfaceFactory $searchResultsFactory
     * @param CollectionProcessorInterface $collectionProcessor
     */
    public function __construct(
        private readonly SubmissionResource $resource,
        private readonly SubmissionFactory $submissionFactory,
        private readonly CollectionFactory $collectionFactory,
        private readonly SubmissionSearchResultsInterfaceFactory $searchResultsFactory,
        private readonly CollectionProcessorInterface $collectionProcessor
    ) {
    }

    /**
     * @inheritDoc
     */
    public function save(SubmissionInterface $submission): SubmissionInterface
    {
        if (!$submission instanceof Submission) {
            throw new CouldNotSaveException(__('Unsupported submission implementation %1.', get_class($submission)));
        }
        try {
            $this->resource->save($submission);
        } catch (\Exception $e) {
            throw new CouldNotSaveException(__('Could not save the submission: %1', $e->getMessage()), $e);
        }

        return $submission;
    }

    /**
     * @inheritDoc
     */
    public function getById(int $submissionId): SubmissionInterface
    {
        $submission = $this->submissionFactory->create();
        $this->resource->load($submission, $submissionId);
        if (!$submission->getId()) {
            throw new NoSuchEntityException(__('The submission with ID "%1" does not exist.', $submissionId));
        }

        return $submission;
    }

    /**
     * @inheritDoc
     */
    public function getList(SearchCriteriaInterface $searchCriteria): SubmissionSearchResultsInterface
    {
        $collection = $this->collectionFactory->create();
        $this->collectionProcessor->process($searchCriteria, $collection);

        $searchResults = $this->searchResultsFactory->create();
        $searchResults->setSearchCriteria($searchCriteria);
        /** @var SubmissionInterface[] $items */
        $items = $collection->getItems();
        $searchResults->setItems($items);
        $searchResults->setTotalCount($collection->getSize());

        return $searchResults;
    }

    /**
     * @inheritDoc
     */
    public function delete(SubmissionInterface $submission): void
    {
        if (!$submission instanceof Submission) {
            throw new CouldNotDeleteException(
                __('Unsupported submission implementation %1.', get_class($submission))
            );
        }
        try {
            $this->resource->delete($submission);
        } catch (\Exception $e) {
            throw new CouldNotDeleteException(__('Could not delete the submission: %1', $e->getMessage()), $e);
        }
    }

    /**
     * @inheritDoc
     */
    public function deleteOlderThan(\DateTimeInterface $before): int
    {
        $utc = \DateTimeImmutable::createFromInterface($before)->setTimezone(new \DateTimeZone('UTC'));

        return $this->resource->deleteCreatedBefore($utc->format('Y-m-d H:i:s'));
    }
}
