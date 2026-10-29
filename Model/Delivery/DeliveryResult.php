<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Delivery;

/**
 * Outcome of one delivery attempt.
 */
class DeliveryResult
{
    /**
     * @param bool $success
     * @param string $message For the submission's delivery log (no personal data)
     * @param bool $retryable Whether another attempt may succeed (timeouts, 5xx); only used from the queue consumer
     */
    public function __construct(
        public readonly bool $success,
        public readonly string $message,
        public readonly bool $retryable = false
    ) {
    }
}
