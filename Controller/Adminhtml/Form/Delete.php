<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Controller\Adminhtml\Form;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;
use PerfCommerce\Forms\Api\FormRepositoryInterface;

class Delete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'PerfCommerce_Forms::forms';

    /**
     * @param Context $context
     * @param FormRepositoryInterface $formRepository
     */
    public function __construct(
        Context $context,
        private readonly FormRepositoryInterface $formRepository
    ) {
        parent::__construct($context);
    }

    /**
     * Delete one form and go back to the grid.
     *
     * @return Redirect
     */
    public function execute(): Redirect
    {
        $redirect = $this->resultRedirectFactory->create()->setPath('*/*/');
        $formId = (int) $this->getRequest()->getParam('form_id');
        if (!$formId) {
            $this->messageManager->addErrorMessage(__('We can\'t find a form to delete.'));
            return $redirect;
        }
        try {
            $this->formRepository->deleteById($formId);
            $this->messageManager->addSuccessMessage(__('The form has been deleted.'));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            return $this->resultRedirectFactory->create()->setPath('*/*/edit', ['form_id' => $formId]);
        }

        return $redirect;
    }
}
