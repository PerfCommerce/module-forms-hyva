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
use PerfCommerce\Forms\Model\Delivery\Processor;
use PerfCommerce\Forms\Model\ResourceModel\Submission\CollectionFactory;

/**
 * Deliver the submissions selected in the grid again.
 */
class MassResend extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'PerfCommerce_Forms::submissions_resend';

    /**
     * @param Context $context
     * @param Filter $filter
     * @param CollectionFactory $collectionFactory
     * @param Processor $processor
     */
    public function __construct(
        Context $context,
        private readonly Filter $filter,
        private readonly CollectionFactory $collectionFactory,
        private readonly Processor $processor
    ) {
        parent::__construct($context);
    }

    /**
     * Resend each and report the counts.
     *
     * @return Redirect
     */
    public function execute(): Redirect
    {
        $delivered = 0;
        $failed = 0;
        /** @var SubmissionInterface $submission */
        foreach ($this->filter->getCollection($this->collectionFactory->create())->getItems() as $submission) {
            $this->processor->process($submission, false, false) ? $delivered++ : $failed++;
        }
        if ($delivered) {
            $this->messageManager->addSuccessMessage(__('%1 submission(s) have been delivered again.', $delivered));
        }
        if ($failed) {
            $this->messageManager->addErrorMessage(
                __('%1 submission(s) could not be delivered; see their delivery log.', $failed)
            );
        }

        return $this->resultRedirectFactory->create()->setPath('*/*/');
    }
}
