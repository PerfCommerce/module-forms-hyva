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
use Magento\Framework\Exception\NoSuchEntityException;
use PerfCommerce\Forms\Api\SubmissionRepositoryInterface;
use PerfCommerce\Forms\Model\Delivery\Processor;

/**
 * Deliver one submission again, right away (no retries, no newsletter step: it ran on submit).
 */
class Resend extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'PerfCommerce_Forms::submissions_resend';

    /**
     * @param Context $context
     * @param SubmissionRepositoryInterface $submissionRepository
     * @param Processor $processor
     */
    public function __construct(
        Context $context,
        private readonly SubmissionRepositoryInterface $submissionRepository,
        private readonly Processor $processor
    ) {
        parent::__construct($context);
    }

    /**
     * Resend and go back to the submission (or the grid when it was deleted after delivery).
     *
     * @return Redirect
     */
    public function execute(): Redirect
    {
        $id = (int) $this->getRequest()->getParam('id');
        $redirect = $this->resultRedirectFactory->create();
        try {
            $submission = $this->submissionRepository->getById($id);
        } catch (NoSuchEntityException) {
            $this->messageManager->addErrorMessage(__('This submission no longer exists.'));
            return $redirect->setPath('*/*/');
        }
        if ($this->processor->process($submission, false, false)) {
            $this->messageManager->addSuccessMessage(__('The submission has been delivered again.'));
        } else {
            $log = $submission->getDeliveryLog();
            $this->messageManager->addErrorMessage(__(
                'The submission could not be delivered: %1',
                (string) (end($log)['message'] ?? '')
            ));
        }
        try {
            $this->submissionRepository->getById($id);
        } catch (NoSuchEntityException) {
            return $redirect->setPath('*/*/');
        }

        return $redirect->setPath('*/*/view', ['id' => $id]);
    }
}
