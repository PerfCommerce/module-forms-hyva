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
use Magento\Ui\Component\MassAction\Filter;
use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Api\FormRepositoryInterface;
use PerfCommerce\Forms\Model\ResourceModel\Form\CollectionFactory;

class MassDelete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'PerfCommerce_Forms::forms';

    /**
     * @param Context $context
     * @param Filter $filter
     * @param CollectionFactory $collectionFactory
     * @param FormRepositoryInterface $formRepository
     */
    public function __construct(
        Context $context,
        private readonly Filter $filter,
        private readonly CollectionFactory $collectionFactory,
        private readonly FormRepositoryInterface $formRepository
    ) {
        parent::__construct($context);
    }

    /**
     * Delete the forms selected in the grid.
     *
     * @return Redirect
     * @throws LocalizedException
     */
    public function execute(): Redirect
    {
        $collection = $this->filter->getCollection($this->collectionFactory->create());
        $deleted = 0;
        /** @var FormInterface $form */
        foreach ($collection->getItems() as $form) {
            $this->formRepository->delete($form);
            $deleted++;
        }
        $this->messageManager->addSuccessMessage(__('A total of %1 form(s) have been deleted.', $deleted));

        return $this->resultRedirectFactory->create()->setPath('*/*/');
    }
}
