<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Submission;

use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Builds the RequestContext of a submit request. The page URL/title and the HubSpot cookie come from the body but are
 * only informational and are format-checked; store, customer and currency come from the request itself.
 */
class RequestContextBuilder
{
    private const HUTK_PATTERN = '/^[a-f0-9]{32}$/';

    /**
     * @param StoreManagerInterface $storeManager
     * @param CustomerSession $customerSession
     * @param RemoteAddress $remoteAddress
     * @param ValueSanitizer $sanitizer
     */
    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly CustomerSession $customerSession,
        private readonly RemoteAddress $remoteAddress,
        private readonly ValueSanitizer $sanitizer
    ) {
    }

    /**
     * Context of the current request.
     *
     * @param array<string,mixed> $body
     * @return RequestContext
     */
    public function build(array $body): RequestContext
    {
        /** @var Store $store */
        $store = $this->storeManager->getStore();
        $customerId = $this->customerSession->isLoggedIn() ? (int) $this->customerSession->getCustomerId() : null;
        $pageUrl = $this->sanitizer->clean($body['page_url'] ?? '');
        $pageTitle = $this->sanitizer->clean($body['page_title'] ?? '');
        $hutk = $this->sanitizer->clean($body['hutk'] ?? '');

        return new RequestContext(
            (int) $store->getId(),
            $customerId ?: null,
            (string) $this->remoteAddress->getRemoteAddress(),
            (string) $store->getCurrentCurrencyCode() ?: null,
            $pageUrl !== null && $pageUrl !== '' && strlen($pageUrl) <= 2048
                && preg_match('#^https?://[^\s"<>]+$#i', $pageUrl) ? $pageUrl : null,
            $pageTitle !== null && $pageTitle !== '' ? mb_substr($pageTitle, 0, 255) : null,
            $hutk !== null && preg_match(self::HUTK_PATTERN, $hutk) ? $hutk : null
        );
    }
}
