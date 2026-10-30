<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Block\Adminhtml\Submission;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;
use PerfCommerce\Forms\Api\Data\SubmissionInterface;
use PerfCommerce\Forms\Model\Delivery\Email\ValueFormatter;
use PerfCommerce\Forms\Model\Form\FormLoader;

/**
 * Payload viewer of a submission: readable values, context, delivery log, Resend and Delete.
 */
class View extends Template
{
    /**
     * @var string
     */
    protected $_template = 'PerfCommerce_Forms::submission/view.phtml';

    /**
     * @var SubmissionInterface|null
     */
    private ?SubmissionInterface $submission = null;

    /**
     * @param Context $context
     * @param FormLoader $formLoader
     * @param ValueFormatter $valueFormatter
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        private readonly FormLoader $formLoader,
        private readonly ValueFormatter $valueFormatter,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Set the submission (the controller loads it).
     *
     * @param SubmissionInterface $submission
     * @return $this
     */
    public function setSubmission(SubmissionInterface $submission): self
    {
        $this->submission = $submission;

        return $this;
    }

    /**
     * The submission, or null.
     *
     * @return SubmissionInterface|null
     */
    public function getSubmission(): ?SubmissionInterface
    {
        return $this->submission;
    }

    /**
     * Rows of label => readable value, in field order (labels as submitted).
     *
     * @return array<int, array{label: string, value: string}>
     */
    public function getRows(): array
    {
        $submission = $this->submission;
        if ($submission === null) {
            return [];
        }
        $fields = $this->formLoader->load($submission)?->getFields();
        $rows = [];
        foreach ($submission->getPayload() as $entry) {
            $name = (string) ($entry['name'] ?? '');
            $rows[] = [
                'label' => (string) ($entry['label'] ?? $name),
                'value' => $this->valueFormatter->format(
                    $entry,
                    $fields?->get($name),
                    $submission->getStoreId(),
                    $submission->getCurrencyCode()
                ),
            ];
        }

        return $rows;
    }

    /**
     * Name of the submission's store view ('' when it no longer exists).
     *
     * @return string
     */
    public function getStoreName(): string
    {
        $storeId = $this->submission?->getStoreId();
        if ($storeId === null) {
            return '';
        }
        try {
            /** @var StoreManagerInterface $storeManager */
            $storeManager = $this->_storeManager;
            return (string) $storeManager->getStore($storeId)->getName();
        } catch (NoSuchEntityException) {
            return '';
        }
    }

    /**
     * Edit URL of the submission's form, or '' when it was deleted.
     *
     * @return string
     */
    public function getFormUrl(): string
    {
        $formId = $this->submission?->getFormId();

        return $formId === null ? '' : $this->getUrl('perfcommerce_forms/form/edit', ['form_id' => $formId]);
    }

    /**
     * Customer edit URL, or ''.
     *
     * @return string
     */
    public function getCustomerUrl(): string
    {
        $customerId = $this->submission?->getCustomerId();

        return $customerId === null ? '' : $this->getUrl('customer/index/edit', ['id' => $customerId]);
    }

    /**
     * Whether the admin may resend.
     *
     * @return bool
     */
    public function canResend(): bool
    {
        return $this->_authorization->isAllowed('PerfCommerce_Forms::submissions_resend');
    }

    /**
     * Whether the admin may delete.
     *
     * @return bool
     */
    public function canDelete(): bool
    {
        return $this->_authorization->isAllowed('PerfCommerce_Forms::submissions_delete');
    }
}
