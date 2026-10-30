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
use Magento\Framework\Exception\LocalizedException;
use PerfCommerce\Forms\Api\SubmissionRepositoryInterface;

/**
 * Delete one submission.
 */
class Delete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'PerfCommerce_Forms::submissions_delete';

    /**
     * @param Context $context
     * @param SubmissionRepositoryInterface $submissionRepository
     */
    public function __construct(
        Context $context,
        private readonly SubmissionRepositoryInterface $submissionRepository
    ) {
        parent::__construct($context);
    }

    /**
     * Delete and go back to the grid.
     *
     * @return Redirect
     */
    public function execute(): Redirect
    {
        try {
            $this->submissionRepository->delete(
                $this->submissionRepository->getById((int) $this->getRequest()->getParam('id'))
            );
            $this->messageManager->addSuccessMessage(__('The submission has been deleted.'));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }

        return $this->resultRedirectFactory->create()->setPath('*/*/');
    }
}
