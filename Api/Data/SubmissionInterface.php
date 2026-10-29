<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Api\Data;

/**
 * A stored form submission: validated values (with a snapshot of the field labels), context and delivery state.
 */
interface SubmissionInterface
{
    public const SUBMISSION_ID = 'submission_id';
    public const FORM_ID = 'form_id';
    public const FORM_IDENTIFIER = 'form_identifier';
    public const FORM_TITLE = 'form_title';
    public const STORE_ID = 'store_id';
    public const CUSTOMER_ID = 'customer_id';
    public const STATUS = 'status';
    public const DELIVERY_METHOD = 'delivery_method';
    public const PAYLOAD = 'payload';
    public const NEWSLETTER = 'newsletter';
    public const CURRENCY_CODE = 'currency_code';
    public const PAGE_URL = 'page_url';
    public const PAGE_TITLE = 'page_title';
    public const HUTK = 'hutk';
    public const DELIVERY_LOG = 'delivery_log';
    public const ATTEMPTS = 'attempts';
    public const CREATED_AT = 'created_at';
    public const DELIVERED_AT = 'delivered_at';

    /**
     * Get the ID.
     *
     * @return int|null
     */
    public function getSubmissionId(): ?int;

    /**
     * ID of the form; null when the form was deleted or is declared in code.
     *
     * @return int|null
     */
    public function getFormId(): ?int;

    /**
     * Set the form ID.
     *
     * @param int|null $formId
     * @return $this
     */
    public function setFormId(?int $formId): self;

    /**
     * Identifier of the form at submit time.
     *
     * @return string
     */
    public function getFormIdentifier(): string;

    /**
     * Set the form identifier.
     *
     * @param string $identifier
     * @return $this
     */
    public function setFormIdentifier(string $identifier): self;

    /**
     * Title of the form at submit time.
     *
     * @return string
     */
    public function getFormTitle(): string;

    /**
     * Set the form title.
     *
     * @param string $title
     * @return $this
     */
    public function setFormTitle(string $title): self;

    /**
     * Store view of the request (never taken from the posted data).
     *
     * @return int|null
     */
    public function getStoreId(): ?int;

    /**
     * Set the store view.
     *
     * @param int|null $storeId
     * @return $this
     */
    public function setStoreId(?int $storeId): self;

    /**
     * Logged-in customer, or null for guests.
     *
     * @return int|null
     */
    public function getCustomerId(): ?int;

    /**
     * Set the customer.
     *
     * @param int|null $customerId
     * @return $this
     */
    public function setCustomerId(?int $customerId): self;

    /**
     * Delivery status (SubmissionStatus value).
     *
     * @return string
     */
    public function getStatus(): string;

    /**
     * Set the delivery status.
     *
     * @param string $status
     * @return $this
     */
    public function setStatus(string $status): self;

    /**
     * Delivery method at submit time (DeliveryMethod value).
     *
     * @return string
     */
    public function getDeliveryMethod(): string;

    /**
     * Set the delivery method.
     *
     * @param string $method
     * @return $this
     */
    public function setDeliveryMethod(string $method): self;

    /**
     * Submitted values in field order.
     *
     * A list of {name, label, type, value}; value is a string, or a list of strings for checkbox groups.
     *
     * @return array<int,array<string,mixed>>
     */
    public function getPayload(): array;

    /**
     * Set the submitted values.
     *
     * @param array<int,array<string,mixed>> $payload
     * @return $this
     */
    public function setPayload(array $payload): self;

    /**
     * The value of a field, or null.
     *
     * @param string $name
     * @return string|string[]|null
     */
    public function getValue(string $name): string|array|null;

    /**
     * Whether the newsletter checkbox was ticked.
     *
     * @return bool
     */
    public function isNewsletter(): bool;

    /**
     * Set the newsletter flag.
     *
     * @param bool $newsletter
     * @return $this
     */
    public function setNewsletter(bool $newsletter): self;

    /**
     * Currency the shopper saw (for currency fields).
     *
     * @return string|null
     */
    public function getCurrencyCode(): ?string;

    /**
     * Set the currency code.
     *
     * @param string|null $code
     * @return $this
     */
    public function setCurrencyCode(?string $code): self;

    /**
     * Page the form was sent from.
     *
     * @return string|null
     */
    public function getPageUrl(): ?string;

    /**
     * Set the page URL.
     *
     * @param string|null $url
     * @return $this
     */
    public function setPageUrl(?string $url): self;

    /**
     * Title of the page the form was sent from.
     *
     * @return string|null
     */
    public function getPageTitle(): ?string;

    /**
     * Set the page title.
     *
     * @param string|null $title
     * @return $this
     */
    public function setPageTitle(?string $title): self;

    /**
     * HubSpot tracking cookie (hubspotutk) of the visitor.
     *
     * @return string|null
     */
    public function getHutk(): ?string;

    /**
     * Set the HubSpot tracking cookie value.
     *
     * @param string|null $hutk
     * @return $this
     */
    public function setHutk(?string $hutk): self;

    /**
     * Delivery attempts: list of {time, status, message}.
     *
     * @return array<int, array{time: string, status: string, message: string}>
     */
    public function getDeliveryLog(): array;

    /**
     * Append a delivery log entry (time in UTC).
     *
     * @param string $status
     * @param string $message
     * @return $this
     */
    public function addDeliveryLogEntry(string $status, string $message): self;

    /**
     * Number of delivery attempts.
     *
     * @return int
     */
    public function getAttempts(): int;

    /**
     * Set the number of delivery attempts.
     *
     * @param int $attempts
     * @return $this
     */
    public function setAttempts(int $attempts): self;

    /**
     * Submit time (UTC).
     *
     * @return string|null
     */
    public function getCreatedAt(): ?string;

    /**
     * Time of the successful delivery (UTC), or null.
     *
     * @return string|null
     */
    public function getDeliveredAt(): ?string;

    /**
     * Set the delivery time.
     *
     * @param string|null $time
     * @return $this
     */
    public function setDeliveredAt(?string $time): self;
}
