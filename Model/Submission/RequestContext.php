<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Submission;

/**
 * Who and where a submission comes from, taken from the request and the session — never from posted data (the posted
 * store_id is informational only).
 */
class RequestContext
{
    /**
     * @param int $storeId
     * @param int|null $customerId
     * @param string $clientIp Only used for the rate limit (hashed), never stored
     * @param string|null $currencyCode
     * @param string|null $pageUrl
     * @param string|null $pageTitle
     * @param string|null $hutk
     */
    public function __construct(
        public readonly int $storeId,
        public readonly ?int $customerId,
        public readonly string $clientIp,
        public readonly ?string $currencyCode = null,
        public readonly ?string $pageUrl = null,
        public readonly ?string $pageTitle = null,
        public readonly ?string $hutk = null
    ) {
    }
}
