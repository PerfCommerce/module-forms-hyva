<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Controller\Adminhtml\Form;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Page;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Result\PageFactory;
use PerfCommerce\Forms\Api\FormRepositoryInterface;

/**
 * Form builder (also used for new forms).
 */
class Edit extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'PerfCommerce_Forms::forms';

    /**
     * @param Context $context
     * @param PageFactory $resultPageFactory
     * @param FormRepositoryInterface $formRepository
     */
    public function __construct(
        Context $context,
        private readonly PageFactory $resultPageFactory,
        private readonly FormRepositoryInterface $formRepository
    ) {
        parent::__construct($context);
    }

    /**
     * Render the form, or go back to the grid for an unknown ID.
     *
     * @return Page|Redirect
     */
    public function execute(): Page|Redirect
    {
        $formId = (int) $this->getRequest()->getParam('form_id');
        $title = __('New Form');
        if ($formId) {
            try {
                $title = __('Edit Form "%1"', $this->formRepository->getById($formId)->getTitle());
            } catch (NoSuchEntityException $e) {
                $this->messageManager->addErrorMessage(__('This form no longer exists.'));
                return $this->resultRedirectFactory->create()->setPath('*/*/');
            }
        }

        /** @var Page $page */
        $page = $this->resultPageFactory->create();
        $page->setActiveMenu('PerfCommerce_Forms::forms');
        $page->getConfig()->getTitle()->prepend((string) __('Forms'));
        $page->getConfig()->getTitle()->prepend((string) $title);

        return $page;
    }
}
