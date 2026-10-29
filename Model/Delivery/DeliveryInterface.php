<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Delivery;

use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Api\Data\SubmissionInterface;

/**
 * Delivers a stored submission (one implementation per delivery method, registered in DeliveryPool).
 */
interface DeliveryInterface
{
    /**
     * Deliver; never throws.
     *
     * @param SubmissionInterface $submission
     * @param FormInterface $form The form's current settings (recipients, HubSpot GUID, …)
     * @return DeliveryResult
     */
    public function deliver(SubmissionInterface $submission, FormInterface $form): DeliveryResult;
}
