<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Controller\Adminhtml\Submission;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Page;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Registry;
use Magento\Framework\View\Result\PageFactory;
use PerfCommerce\Forms\Api\SubmissionRepositoryInterface;
use PerfCommerce\Forms\Block\Adminhtml\Submission\View as ViewBlock;

/**
 * One submission: values, context and delivery log.
 */
class View extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'PerfCommerce_Forms::submissions';

    /**
     * @param Context $context
     * @param PageFactory $resultPageFactory
     * @param SubmissionRepositoryInterface $submissionRepository
     */
    public function __construct(
        Context $context,
        private readonly PageFactory $resultPageFactory,
        private readonly SubmissionRepositoryInterface $submissionRepository
    ) {
        parent::__construct($context);
    }

    /**
     * Render the page.
     *
     * @return Page|Redirect
     */
    public function execute(): Page|Redirect
    {
        try {
            $submission = $this->submissionRepository->getById((int) $this->getRequest()->getParam('id'));
        } catch (NoSuchEntityException) {
            $this->messageManager->addErrorMessage(__('This submission no longer exists.'));
            return $this->resultRedirectFactory->create()->setPath('*/*/');
        }

        /** @var Page $page */
        $page = $this->resultPageFactory->create();
        $page->setActiveMenu('PerfCommerce_Forms::submissions');
        $page->getConfig()->getTitle()->prepend((string) __('Form Submissions'));
        $page->getConfig()->getTitle()->prepend(
            (string) __('Submission #%1 (%2)', $submission->getSubmissionId(), $submission->getFormTitle())
        );
        $block = $page->getLayout()->getBlock('perfcommerce.forms.submission.view');
        if ($block instanceof ViewBlock) {
            $block->setSubmission($submission);
        }

        return $page;
    }
}
