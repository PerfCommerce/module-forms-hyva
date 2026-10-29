<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\ViewModel;

use Magento\Framework\Escaper;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PerfCommerce\Forms\Api\Data\FieldType;
use PerfCommerce\Forms\Api\Data\FieldWidth;
use PerfCommerce\Forms\Model\Form\Field;

/**
 * Markup helpers for form fields: input type, constraint attributes (the browser's hints; the server validates),
 * autocomplete tokens, grid width and the currency symbol.
 */
class FieldRenderer implements ArgumentInterface
{
    /**
     * Autocomplete tokens for common field names (HTML autofill detail tokens).
     */
    private const AUTOCOMPLETE = [
        'name' => 'name', 'fullname' => 'name', 'firstname' => 'given-name', 'first_name' => 'given-name',
        'lastname' => 'family-name', 'last_name' => 'family-name', 'email' => 'email', 'telephone' => 'tel',
        'phone' => 'tel', 'company' => 'organization', 'street' => 'street-address', 'city' => 'address-level2',
        'postcode' => 'postal-code', 'zip' => 'postal-code', 'country' => 'country-name', 'website' => 'url',
    ];

    /**
     * @param Escaper $escaper
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        private readonly Escaper $escaper,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * The <input type> of a single-input field.
     *
     * @param Field $field
     * @return string
     */
    public function getInputType(Field $field): string
    {
        return match ($field->getFieldType()) {
            FieldType::Email => 'email',
            FieldType::Tel => 'tel',
            FieldType::Number, FieldType::Currency => 'number',
            FieldType::Date => 'date',
            FieldType::Hidden => 'hidden',
            default => 'text',
        };
    }

    /**
     * Escaped constraint and hint attributes of a single-input field (or text area).
     *
     * @param Field $field
     * @return string
     */
    public function getInputAttributes(Field $field): string
    {
        $type = $field->getFieldType();
        $attributes = [];
        if ($field->required) {
            $attributes['required'] = null;
            $attributes['aria-required'] = 'true';
        }
        if ($field->placeholder !== null && $type !== FieldType::Date) {
            $attributes['placeholder'] = $field->placeholder;
        }
        if ($type?->isText() && $type !== FieldType::Hidden) {
            $attributes['maxlength'] = (string) $field->getEffectiveMaxLength();
            if ($field->minLength !== null && $field->minLength > 0) {
                $attributes['minlength'] = (string) $field->minLength;
            }
        }
        if ($type?->hasRange()) {
            foreach (['min' => $field->min, 'max' => $field->max] as $name => $value) {
                if ($value !== null) {
                    $attributes[$name] = $value;
                }
            }
        }
        if ($type === FieldType::Currency) {
            $attributes['step'] = '0.01';
            $attributes['inputmode'] = 'decimal';
        } elseif ($type === FieldType::Number) {
            $attributes['step'] = 'any';
            $attributes['inputmode'] = 'decimal';
        }
        $autocomplete = $this->getAutocomplete($field);
        if ($autocomplete !== null) {
            $attributes['autocomplete'] = $autocomplete;
        }

        return $this->render($attributes);
    }

    /**
     * Autocomplete token for the field, or null.
     *
     * @param Field $field
     * @return string|null
     */
    public function getAutocomplete(Field $field): ?string
    {
        return match ($field->getFieldType()) {
            FieldType::Email => 'email',
            FieldType::Tel => 'tel',
            FieldType::Hidden, FieldType::Date, FieldType::Number, FieldType::Currency => null,
            default => self::AUTOCOMPLETE[$field->name] ?? null,
        };
    }

    /**
     * Grid classes: half-width fields sit side by side from the "sm" breakpoint.
     *
     * @param Field $field
     * @return string
     */
    public function getWidthClass(Field $field): string
    {
        return $field->width === FieldWidth::Half->value ? 'sm:col-span-1' : 'sm:col-span-2';
    }

    /**
     * Symbol of the currency the shopper sees (the block cache varies by currency for forms with a currency field).
     *
     * @return string
     */
    public function getCurrencySymbol(): string
    {
        /** @var Store $store */
        $store = $this->storeManager->getStore();
        $currency = $store->getCurrentCurrency();

        return (string) ($currency->getCurrencySymbol() ?: $currency->getCode());
    }

    /**
     * Whether a choice field has this value preselected.
     *
     * @param Field $field
     * @param string $value
     * @return bool
     */
    public function isDefault(Field $field, string $value): bool
    {
        if ($field->getFieldType() === FieldType::CheckboxGroup) {
            return in_array($value, $field->getDefaultValues(), true);
        }

        return $field->defaultValue === $value;
    }

    /**
     * Render attributes (null value = boolean attribute).
     *
     * @param array<string,string|null> $attributes
     * @return string
     */
    private function render(array $attributes): string
    {
        $parts = [];
        foreach ($attributes as $name => $value) {
            $parts[] = $value === null ? $name : sprintf('%s="%s"', $name, $this->escaper->escapeHtmlAttr($value));
        }

        return implode(' ', $parts);
    }
}
