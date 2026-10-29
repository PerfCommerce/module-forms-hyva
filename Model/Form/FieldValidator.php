<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Form;

use Magento\Framework\Phrase;
use PerfCommerce\Forms\Api\Data\FieldType;
use PerfCommerce\Forms\Api\Data\FieldWidth;
use PerfCommerce\Forms\Api\Data\TextFormat;

/**
 * Validates the field definitions of a form (admin input or a form declared in code).
 */
class FieldValidator
{
    public const NAME_PATTERN = '/^[a-z0-9_]{1,64}$/';
    public const MAX_FIELDS = 100;
    public const MAX_OPTIONS = 200;

    /**
     * Quotes, angle brackets and control characters could break out of the class attribute.
     */
    private const CSS_CLASS_PATTERN = '/^[^"\'<>\x00-\x1F\x7F]*$/';

    /**
     * @param ValueFormat $valueFormat
     */
    public function __construct(
        private readonly ValueFormat $valueFormat
    ) {
    }

    /**
     * All problems found, each prefixed with the field's position and name; empty when valid.
     *
     * @param FieldList $fields
     * @return Phrase[]
     */
    public function validate(FieldList $fields): array
    {
        $errors = [];
        if (count($fields) === 0) {
            $errors[] = __('Add at least one field.');
        }
        if (count($fields) > self::MAX_FIELDS) {
            $errors[] = __('A form can have at most %1 fields.', self::MAX_FIELDS);
        }

        $seen = [];
        foreach ($fields->all() as $index => $field) {
            $prefix = sprintf('%d (%s)', $index + 1, $field->name !== '' ? $field->name : $field->label);
            foreach ($this->validateField($field) as $message) {
                $errors[] = __('Field %1: %2', $prefix, $message);
            }
            if ($field->name !== '' && isset($seen[$field->name])) {
                $errors[] = __('Field %1: the name "%2" is used more than once.', $prefix, $field->name);
            }
            $seen[$field->name] = true;
        }

        return $errors;
    }

    /**
     * Problems of one field (without prefix).
     *
     * @param Field $field
     * @return Phrase[]
     */
    private function validateField(Field $field): array
    {
        $errors = [];
        if (!preg_match(self::NAME_PATTERN, $field->name)) {
            $errors[] = __('the name may contain only lowercase letters, digits and "_" (at most 64 characters).');
        } elseif (in_array($field->name, FieldList::RESERVED_NAMES, true)) {
            $errors[] = __(
                'the name "%1" is reserved (%2).',
                $field->name,
                implode(', ', FieldList::RESERVED_NAMES)
            );
        }
        $type = $field->getFieldType();
        if ($type === null) {
            $errors[] = __('"%1" is not a valid field type.', $field->type);
            return $errors;
        }
        if ($type !== FieldType::Hidden && $field->label === '') {
            $errors[] = __('the label is required.');
        }
        if (mb_strlen($field->label) > 255 || mb_strlen((string) $field->placeholder) > 255) {
            $errors[] = __('the label and placeholder can have at most 255 characters.');
        }
        if (FieldWidth::tryFrom($field->width) === null) {
            $errors[] = __('"%1" is not a valid width.', $field->width);
        }
        if (TextFormat::tryFrom($field->format) === null) {
            $errors[] = __('"%1" is not a valid format.', $field->format);
        }
        $cssClass = (string) $field->cssClass;
        if (mb_strlen($cssClass) > 255 || !preg_match(self::CSS_CLASS_PATTERN, $cssClass)) {
            $errors[] = __('the CSS classes can have at most 255 characters and no quotes or angle brackets.');
        }

        return [
            ...$errors,
            ...$this->validateOptions($field, $type),
            ...$this->validateRange($field, $type),
            ...$this->validateText($field, $type),
            ...$this->validateDefault($field, $type),
        ];
    }

    /**
     * Options are required for dropdowns, radios and checkbox groups: labels and unique values.
     *
     * @param Field $field
     * @param FieldType $type
     * @return Phrase[]
     */
    private function validateOptions(Field $field, FieldType $type): array
    {
        if (!$type->hasOptions()) {
            return [];
        }
        if ($field->options === []) {
            return [__('add at least one option.')];
        }
        $errors = [];
        if (count($field->options) > self::MAX_OPTIONS) {
            $errors[] = __('at most %1 options are allowed.', self::MAX_OPTIONS);
        }
        $values = [];
        foreach ($field->options as $index => $option) {
            if ($option->label === '' || $option->value === '') {
                $errors[] = __('option %1 needs a label and a value.', $index + 1);
            }
            if (mb_strlen($option->label) > 255 || mb_strlen($option->value) > 255) {
                $errors[] = __('option %1: label and value can have at most 255 characters.', $index + 1);
            }
            if ($type === FieldType::CheckboxGroup && str_contains($option->value, ',')) {
                $errors[] = __('option %1: checkbox group values can\'t contain commas.', $index + 1);
            }
            if ($option->value !== '' && isset($values[$option->value])) {
                $errors[] = __('the option value "%1" is used more than once.', $option->value);
            }
            $values[$option->value] = true;
        }

        return $errors;
    }

    /**
     * Min/max: numbers for number and currency fields, ISO dates for date fields, min not above max.
     *
     * @param Field $field
     * @param FieldType $type
     * @return Phrase[]
     */
    private function validateRange(Field $field, FieldType $type): array
    {
        if ($field->min === null && $field->max === null) {
            return [];
        }
        if (!$type->hasRange()) {
            return [__('minimum and maximum only apply to number, currency and date fields.')];
        }
        $errors = [];
        foreach (['minimum' => $field->min, 'maximum' => $field->max] as $label => $value) {
            if ($value === null) {
                continue;
            }
            $valid = $type === FieldType::Date
                ? $this->valueFormat->isIsoDate($value)
                : $this->valueFormat->isDecimal($value);
            if (!$valid) {
                $errors[] = $type === FieldType::Date
                    ? __('the %1 must be a date as YYYY-MM-DD.', $label)
                    : __('the %1 must be a number (use "." for decimals).', $label);
            }
        }
        if (!$errors && $field->min !== null && $field->max !== null) {
            $tooHigh = $type === FieldType::Date
                ? strcmp($field->min, $field->max) > 0
                : (float) $field->min > (float) $field->max;
            if ($tooHigh) {
                $errors[] = __('the minimum is greater than the maximum.');
            }
        }

        return $errors;
    }

    /**
     * Length limits and pattern only apply to text values; the pattern must compile.
     *
     * @param Field $field
     * @param FieldType $type
     * @return Phrase[]
     */
    private function validateText(Field $field, FieldType $type): array
    {
        $errors = [];
        $hasLength = $field->minLength !== null || $field->maxLength !== null;
        if (($hasLength || $field->pattern !== null) && !$type->isText()) {
            return [__('length limits and patterns only apply to text, email, phone, text area and hidden fields.')];
        }
        if ($field->format !== '' && $type !== FieldType::Text) {
            $errors[] = __('the format check only applies to text fields (email and phone fields check their own).');
        }
        $cap = $type->defaultMaxLength();
        if ($field->minLength !== null && ($field->minLength < 0 || $field->minLength > $cap)) {
            $errors[] = __('the minimum length must be between 0 and %1.', $cap);
        }
        if ($field->maxLength !== null && ($field->maxLength < 1 || $field->maxLength > $cap)) {
            $errors[] = __('the maximum length must be between 1 and %1.', $cap);
        }
        if ($field->minLength !== null && $field->maxLength !== null && $field->minLength > $field->maxLength) {
            $errors[] = __('the minimum length is greater than the maximum length.');
        }
        $pattern = $field->pattern;
        if ($pattern !== null && (mb_strlen($pattern) > 500 || !$this->valueFormat->isValidPattern($pattern))) {
            $errors[] = __('the pattern is not a valid regular expression (at most 500 characters).');
        }

        return $errors;
    }

    /**
     * A default value of a choice field must be one of its options.
     *
     * @param Field $field
     * @param FieldType $type
     * @return Phrase[]
     */
    private function validateDefault(Field $field, FieldType $type): array
    {
        if ($field->defaultValue === null) {
            return [];
        }
        if (mb_strlen($field->defaultValue) > $type->defaultMaxLength()) {
            return [__('the default value is too long.')];
        }
        if ($type->hasOptions()) {
            $defaults = $type === FieldType::CheckboxGroup ? $field->getDefaultValues() : [$field->defaultValue];
            $unknown = array_diff($defaults, $field->getOptionValues());
            if ($unknown) {
                return [__('the default value "%1" is not one of the option values.', implode(', ', $unknown))];
            }
        }
        if ($type === FieldType::Checkbox && !in_array($field->defaultValue, ['0', '1'], true)) {
            return [__('the default value of a checkbox is 1 (checked) or 0.')];
        }
        if ($type === FieldType::Date && !$this->valueFormat->isIsoDate($field->defaultValue)) {
            return [__('the default value must be a date as YYYY-MM-DD.')];
        }
        if ($type->isNumeric() && !$this->valueFormat->isDecimal($field->defaultValue)) {
            return [__('the default value must be a number.')];
        }

        return [];
    }
}
