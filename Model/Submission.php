<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model;

use Magento\Framework\Model\AbstractModel;
use PerfCommerce\Forms\Api\Data\SubmissionInterface;
use PerfCommerce\Forms\Api\Data\SubmissionStatus;
use PerfCommerce\Forms\Model\ResourceModel\Submission as SubmissionResource;

/**
 * A stored submission. Payload and delivery log are JSON columns (DECISIONS D2). Not rendered on the storefront, so it
 * has no cache tag.
 */
class Submission extends AbstractModel implements SubmissionInterface
{
    /**
     * @var string
     */
    protected $_eventPrefix = 'perfcommerce_form_submission';

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init(SubmissionResource::class);
    }

    /**
     * @inheritDoc
     */
    public function getSubmissionId(): ?int
    {
        return $this->nullableInt(self::SUBMISSION_ID);
    }

    /**
     * @inheritDoc
     */
    public function getFormId(): ?int
    {
        return $this->nullableInt(self::FORM_ID);
    }

    /**
     * @inheritDoc
     */
    public function setFormId(?int $formId): SubmissionInterface
    {
        return $this->setData(self::FORM_ID, $formId);
    }

    /**
     * @inheritDoc
     */
    public function getFormIdentifier(): string
    {
        return (string) $this->getData(self::FORM_IDENTIFIER);
    }

    /**
     * @inheritDoc
     */
    public function setFormIdentifier(string $identifier): SubmissionInterface
    {
        return $this->setData(self::FORM_IDENTIFIER, $identifier);
    }

    /**
     * @inheritDoc
     */
    public function getFormTitle(): string
    {
        return (string) $this->getData(self::FORM_TITLE);
    }

    /**
     * @inheritDoc
     */
    public function setFormTitle(string $title): SubmissionInterface
    {
        return $this->setData(self::FORM_TITLE, $title);
    }

    /**
     * @inheritDoc
     */
    public function getStoreId(): ?int
    {
        return $this->nullableInt(self::STORE_ID);
    }

    /**
     * @inheritDoc
     */
    public function setStoreId(?int $storeId): SubmissionInterface
    {
        return $this->setData(self::STORE_ID, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function getCustomerId(): ?int
    {
        return $this->nullableInt(self::CUSTOMER_ID);
    }

    /**
     * @inheritDoc
     */
    public function setCustomerId(?int $customerId): SubmissionInterface
    {
        return $this->setData(self::CUSTOMER_ID, $customerId);
    }

    /**
     * @inheritDoc
     */
    public function getStatus(): string
    {
        return (string) ($this->getData(self::STATUS) ?? SubmissionStatus::Pending->value);
    }

    /**
     * @inheritDoc
     */
    public function setStatus(string $status): SubmissionInterface
    {
        return $this->setData(self::STATUS, $status);
    }

    /**
     * @inheritDoc
     */
    public function getDeliveryMethod(): string
    {
        return (string) $this->getData(self::DELIVERY_METHOD);
    }

    /**
     * @inheritDoc
     */
    public function setDeliveryMethod(string $method): SubmissionInterface
    {
        return $this->setData(self::DELIVERY_METHOD, $method);
    }

    /**
     * @inheritDoc
     */
    public function getPayload(): array
    {
        return $this->decodeList(self::PAYLOAD);
    }

    /**
     * @inheritDoc
     */
    public function setPayload(array $payload): SubmissionInterface
    {
        return $this->setData(self::PAYLOAD, $this->encode(array_values($payload)));
    }

    /**
     * @inheritDoc
     */
    public function getValue(string $name): string|array|null
    {
        foreach ($this->getPayload() as $entry) {
            if (is_array($entry) && ($entry['name'] ?? null) === $name) {
                return $entry['value'] ?? null;
            }
        }

        return null;
    }

    /**
     * @inheritDoc
     */
    public function isNewsletter(): bool
    {
        return (bool) $this->getData(self::NEWSLETTER);
    }

    /**
     * @inheritDoc
     */
    public function setNewsletter(bool $newsletter): SubmissionInterface
    {
        return $this->setData(self::NEWSLETTER, (int) $newsletter);
    }

    /**
     * @inheritDoc
     */
    public function getCurrencyCode(): ?string
    {
        return $this->nullableString(self::CURRENCY_CODE);
    }

    /**
     * @inheritDoc
     */
    public function setCurrencyCode(?string $code): SubmissionInterface
    {
        return $this->setData(self::CURRENCY_CODE, $code);
    }

    /**
     * @inheritDoc
     */
    public function getPageUrl(): ?string
    {
        return $this->nullableString(self::PAGE_URL);
    }

    /**
     * @inheritDoc
     */
    public function setPageUrl(?string $url): SubmissionInterface
    {
        return $this->setData(self::PAGE_URL, $url);
    }

    /**
     * @inheritDoc
     */
    public function getPageTitle(): ?string
    {
        return $this->nullableString(self::PAGE_TITLE);
    }

    /**
     * @inheritDoc
     */
    public function setPageTitle(?string $title): SubmissionInterface
    {
        return $this->setData(self::PAGE_TITLE, $title);
    }

    /**
     * @inheritDoc
     */
    public function getHutk(): ?string
    {
        return $this->nullableString(self::HUTK);
    }

    /**
     * @inheritDoc
     */
    public function setHutk(?string $hutk): SubmissionInterface
    {
        return $this->setData(self::HUTK, $hutk);
    }

    /**
     * @inheritDoc
     */
    public function getDeliveryLog(): array
    {
        return $this->decodeList(self::DELIVERY_LOG);
    }

    /**
     * @inheritDoc
     */
    public function addDeliveryLogEntry(string $status, string $message): SubmissionInterface
    {
        $log = $this->getDeliveryLog();
        $log[] = ['time' => gmdate('Y-m-d H:i:s'), 'status' => $status, 'message' => $message];

        return $this->setData(self::DELIVERY_LOG, $this->encode($log));
    }

    /**
     * @inheritDoc
     */
    public function getAttempts(): int
    {
        return (int) $this->getData(self::ATTEMPTS);
    }

    /**
     * @inheritDoc
     */
    public function setAttempts(int $attempts): SubmissionInterface
    {
        return $this->setData(self::ATTEMPTS, $attempts);
    }

    /**
     * @inheritDoc
     */
    public function getCreatedAt(): ?string
    {
        return $this->nullableString(self::CREATED_AT);
    }

    /**
     * @inheritDoc
     */
    public function getDeliveredAt(): ?string
    {
        return $this->nullableString(self::DELIVERED_AT);
    }

    /**
     * @inheritDoc
     */
    public function setDeliveredAt(?string $time): SubmissionInterface
    {
        return $this->setData(self::DELIVERED_AT, $time);
    }

    /**
     * A JSON list column as an array ([] when empty or invalid).
     *
     * @param string $key
     * @return array<int, mixed>
     */
    private function decodeList(string $key): array
    {
        $value = $this->getData($key);
        if (is_array($value)) {
            return array_values($value);
        }
        if (!is_string($value) || $value === '') {
            return [];
        }
        try {
            $decoded = json_decode($value, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }

        return is_array($decoded) ? array_values($decoded) : [];
    }

    /**
     * JSON for a list column.
     *
     * @param array<int,mixed> $value
     * @return string
     */
    private function encode(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Stored value as a string; null and '' become null.
     *
     * @param string $key
     * @return string|null
     */
    private function nullableString(string $key): ?string
    {
        $value = $this->getData($key);
        return $value === null || $value === '' ? null : (string) $value;
    }

    /**
     * Stored value as an int; null and '' become null.
     *
     * @param string $key
     * @return int|null
     */
    private function nullableInt(string $key): ?int
    {
        $value = $this->getData($key);
        return $value === null || $value === '' ? null : (int) $value;
    }
}
