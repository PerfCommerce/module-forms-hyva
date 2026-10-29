<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Delivery\Step;

use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Api\Data\SubmissionInterface;

/**
 * Work done for a submission before its delivery (e.g. the newsletter sign-up); registered in di.xml on the Processor.
 */
interface StepInterface
{
    /**
     * Run; return a note for the submission's delivery log, or null. May throw: the Processor logs it and continues.
     *
     * @param SubmissionInterface $submission
     * @param FormInterface $form
     * @return string|null
     */
    public function execute(SubmissionInterface $submission, FormInterface $form): ?string;
}
