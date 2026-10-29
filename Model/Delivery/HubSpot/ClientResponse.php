<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Delivery\HubSpot;

/**
 * Status and body of a HubSpot API call (status 0 = no answer: network error or timeout).
 */
class ClientResponse
{
    /**
     * @param int $status
     * @param string $body
     * @param string $error Transport error, when there was no answer
     */
    public function __construct(
        public readonly int $status,
        public readonly string $body,
        public readonly string $error = ''
    ) {
    }
}
