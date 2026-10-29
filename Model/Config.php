<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Typed access to the module configuration (Stores → Configuration → PerfCommerce → Forms).
 */
class Config
{
    public const XML_PATH_CONSENT_TEXT = 'perfcommerce_forms/general/consent_text';
    public const XML_PATH_NEWSLETTER_TEXT = 'perfcommerce_forms/general/newsletter_text';
    public const XML_PATH_URL_PARAM = 'perfcommerce_forms/general/url_param';
    public const XML_PATH_ASYNC = 'perfcommerce_forms/delivery/async';
    public const XML_PATH_RATE_LIMIT_COUNT = 'perfcommerce_forms/security/rate_limit_count';
    public const XML_PATH_RATE_LIMIT_WINDOW = 'perfcommerce_forms/security/rate_limit_window';
    public const XML_PATH_HUBSPOT_PORTAL_ID = 'perfcommerce_forms/hubspot/portal_id';
    public const XML_PATH_HUBSPOT_NEWSLETTER_PROPERTY = 'perfcommerce_forms/hubspot/newsletter_property';
    public const XML_PATH_HUBSPOT_SUBSCRIPTION_TYPE_ID = 'perfcommerce_forms/hubspot/subscription_type_id';
    public const XML_PATH_RETENTION_DAYS = 'perfcommerce_forms/retention/days';

    /**
     * reCAPTCHA form key (recaptcha_frontend/type_for/<key>), added to Magento's reCAPTCHA settings by this module.
     */
    public const RECAPTCHA_KEY = 'perfcommerce_forms';

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * HTML of the mandatory consent checkbox label (store view scope; may contain links and CMS directives).
     *
     * @param int $storeId
     * @return string
     */
    public function getConsentText(int $storeId): string
    {
        return trim((string) $this->scopeConfig->getValue(
            self::XML_PATH_CONSENT_TEXT,
            ScopeInterface::SCOPE_STORE,
            $storeId
        ));
    }

    /**
     * HTML of the optional newsletter checkbox label (store view scope).
     *
     * @param int $storeId
     * @return string
     */
    public function getNewsletterText(int $storeId): string
    {
        return trim((string) $this->scopeConfig->getValue(
            self::XML_PATH_NEWSLETTER_TEXT,
            ScopeInterface::SCOPE_STORE,
            $storeId
        ));
    }

    /**
     * Whether "?pform=<identifier>" opens a form in a modal on CMS pages.
     *
     * @param int $storeId
     * @return bool
     */
    public function isUrlParamEnabled(int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_URL_PARAM, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Whether delivery (newsletter, email, HubSpot) runs from the queue instead of during the submit request (global).
     *
     * @return bool
     */
    public function isAsync(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ASYNC);
    }

    /**
     * Submit attempts allowed per IP address within the window; 0 turns the limit off (global).
     *
     * @return int
     */
    public function getRateLimitCount(): int
    {
        return max(0, (int) $this->scopeConfig->getValue(self::XML_PATH_RATE_LIMIT_COUNT));
    }

    /**
     * Rate limit window in seconds (global, at least 1).
     *
     * @return int
     */
    public function getRateLimitWindow(): int
    {
        return max(1, (int) $this->scopeConfig->getValue(self::XML_PATH_RATE_LIMIT_WINDOW));
    }

    /**
     * HubSpot portal (account) ID for a store view's website; '' when not configured.
     *
     * @param int $storeId
     * @return string
     */
    public function getHubspotPortalId(int $storeId): string
    {
        return trim((string) $this->scopeConfig->getValue(
            self::XML_PATH_HUBSPOT_PORTAL_ID,
            ScopeInterface::SCOPE_STORE,
            $storeId
        ));
    }

    /**
     * HubSpot contact property that receives the newsletter checkbox ("true"/"false"); '' = not sent.
     *
     * @param int $storeId
     * @return string
     */
    public function getHubspotNewsletterProperty(int $storeId): string
    {
        return trim((string) $this->scopeConfig->getValue(
            self::XML_PATH_HUBSPOT_NEWSLETTER_PROPERTY,
            ScopeInterface::SCOPE_STORE,
            $storeId
        ));
    }

    /**
     * HubSpot subscription type ID for the newsletter consent (legal consent communications); null = not sent.
     *
     * @param int $storeId
     * @return int|null
     */
    public function getHubspotSubscriptionTypeId(int $storeId): ?int
    {
        $value = trim((string) $this->scopeConfig->getValue(
            self::XML_PATH_HUBSPOT_SUBSCRIPTION_TYPE_ID,
            ScopeInterface::SCOPE_STORE,
            $storeId
        ));

        return ctype_digit($value) ? (int) $value : null;
    }

    /**
     * Days submissions are kept before the retention job deletes them; 0 keeps them forever (global).
     *
     * @return int
     */
    public function getRetentionDays(): int
    {
        return max(0, (int) $this->scopeConfig->getValue(self::XML_PATH_RETENTION_DAYS));
    }
}
