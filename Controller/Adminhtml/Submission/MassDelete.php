<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Controller\Adminhtml\Submission;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Ui\Component\MassAction\Filter;
use PerfCommerce\Forms\Api\Data\SubmissionInterface;
use PerfCommerce\Forms\Api\SubmissionRepositoryInterface;
use PerfCommerce\Forms\Model\ResourceModel\Submission\CollectionFactory;

/**
 * Delete the submissions selected in the grid.
 */
class MassDelete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'PerfCommerce_Forms::submissions_delete';

    /**
     * @param Context $context
     * @param Filter $filter
     * @param CollectionFactory $collectionFactory
     * @param SubmissionRepositoryInterface $submissionRepository
     */
    public function __construct(
        Context $context,
        private readonly Filter $filter,
        private readonly CollectionFactory $collectionFactory,
        private readonly SubmissionRepositoryInterface $submissionRepository
    ) {
        parent::__construct($context);
    }

    /**
     * Delete and report.
     *
     * @return Redirect
     */
    public function execute(): Redirect
    {
        $deleted = 0;
        /** @var SubmissionInterface $submission */
        foreach ($this->filter->getCollection($this->collectionFactory->create())->getItems() as $submission) {
            $this->submissionRepository->delete($submission);
            $deleted++;
        }
        $this->messageManager->addSuccessMessage(__('A total of %1 submission(s) have been deleted.', $deleted));

        return $this->resultRedirectFactory->create()->setPath('*/*/');
    }
}
