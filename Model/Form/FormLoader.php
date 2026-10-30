<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Form;

use Magento\Framework\Exception\NoSuchEntityException;
use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Api\Data\SubmissionInterface;
use PerfCommerce\Forms\Api\FormRepositoryInterface;

/**
 * The form of a stored submission, for delivery and Resend (also when it has been disabled since), stored or declared
 * in code; null when deleted.
 */
class FormLoader
{
    /**
     * @param FormRepositoryInterface $formRepository
     * @param CodeFormPool $codeFormPool
     */
    public function __construct(
        private readonly FormRepositoryInterface $formRepository,
        private readonly CodeFormPool $codeFormPool
    ) {
    }

    /**
     * Current definition of the submission's form, or null.
     *
     * @param SubmissionInterface $submission
     * @return FormInterface|null
     */
    public function load(SubmissionInterface $submission): ?FormInterface
    {
        $formId = $submission->getFormId();
        if ($formId === null) {
            // A form declared in code (submissions of deleted forms have no ID and no "code-" identifier).
            $identifier = $submission->getFormIdentifier();
            return $this->codeFormPool->isCodeIdentifier($identifier) ? $this->codeFormPool->get($identifier) : null;
        }
        try {
            return $this->formRepository->getById($formId);
        } catch (NoSuchEntityException) {
            return null;
        }
    }
}
