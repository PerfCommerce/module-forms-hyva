<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Delivery\Email;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use PerfCommerce\Forms\Api\Data\FieldType;
use PerfCommerce\Forms\Model\Form\Field;

/**
 * Human-readable submission values for emails and the admin (DECISIONS D4/D5): option labels instead of values,
 * Yes/No for checkboxes, dates and currency amounts in the store view's locale.
 */
class ValueFormatter
{
    private const XML_PATH_LOCALE = 'general/locale/code';

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * Readable value of a payload entry.
     *
     * @param array<string,mixed> $entry {name, label, type, value}
     * @param Field|null $field The field's current definition (for option labels), if it still exists
     * @param int|null $storeId
     * @param string|null $currencyCode
     * @return string
     */
    public function format(array $entry, ?Field $field, ?int $storeId, ?string $currencyCode): string
    {
        $value = $entry['value'] ?? '';
        $type = FieldType::tryFrom((string) ($entry['type'] ?? ''));
        if ($type === FieldType::Checkbox) {
            return $value === '1' ? (string) __('Yes') : (string) __('No');
        }
        if (is_array($value)) {
            return implode(', ', array_map(fn ($item): string => $this->optionLabel($field, (string) $item), $value));
        }
        $value = (string) $value;
        if ($value === '') {
            return '';
        }

        return match ($type) {
            FieldType::Select, FieldType::Radio => $this->optionLabel($field, $value),
            FieldType::Date => $this->formatDate($value, $storeId),
            FieldType::Currency => $this->formatCurrency($value, $storeId, $currencyCode),
            default => $value,
        };
    }

    /**
     * Label of an option value (the value itself when the option no longer exists).
     *
     * @param Field|null $field
     * @param string $value
     * @return string
     */
    private function optionLabel(?Field $field, string $value): string
    {
        foreach ($field?->options ?? [] as $option) {
            if ($option->value === $value) {
                return $option->label;
            }
        }

        return $value;
    }

    /**
     * ISO date in the locale's medium format.
     *
     * @param string $value
     * @param int|null $storeId
     * @return string
     */
    private function formatDate(string $value, ?int $storeId): string
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, new \DateTimeZone('UTC'));
        if ($date === false) {
            return $value;
        }
        $formatter = new \IntlDateFormatter(
            $this->locale($storeId),
            \IntlDateFormatter::MEDIUM,
            \IntlDateFormatter::NONE,
            'UTC'
        );

        return (string) ($formatter->format($date) ?: $value);
    }

    /**
     * Amount with the currency the shopper saw.
     *
     * @param string $value
     * @param int|null $storeId
     * @param string|null $currencyCode
     * @return string
     */
    private function formatCurrency(string $value, ?int $storeId, ?string $currencyCode): string
    {
        if ($currencyCode === null || !is_numeric($value)) {
            return $value;
        }
        $formatter = new \NumberFormatter($this->locale($storeId), \NumberFormatter::CURRENCY);

        return (string) ($formatter->formatCurrency((float) $value, $currencyCode) ?: $value . ' ' . $currencyCode);
    }

    /**
     * Locale of the store view.
     *
     * @param int|null $storeId
     * @return string
     */
    private function locale(?int $storeId): string
    {
        return (string) ($this->scopeConfig->getValue(self::XML_PATH_LOCALE, ScopeInterface::SCOPE_STORE, $storeId)
            ?: 'en_US');
    }
}
