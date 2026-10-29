<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Submission;

use Magento\Framework\Validator\EmailAddress;
use PerfCommerce\Forms\Api\Data\FieldType;
use PerfCommerce\Forms\Api\Data\TextFormat;
use PerfCommerce\Forms\Model\Form\Field;
use PerfCommerce\Forms\Model\Form\FieldList;
use PerfCommerce\Forms\Model\Form\ValueFormat;

/**
 * Validates submitted values against the stored form definition (the server is the authority; client checks are UX).
 *
 * Unknown keys are dropped, every value is sanitised (ValueSanitizer), types, lengths, ranges, patterns and option
 * values are checked, and the consent must be given. The result keeps the field order and a snapshot of the labels.
 */
class PayloadValidator
{
    public const MAX_PAYLOAD_BYTES = 65536;

    /**
     * @param ValueSanitizer $sanitizer
     * @param ValueFormat $valueFormat
     * @param EmailAddress $emailValidator
     */
    public function __construct(
        private readonly ValueSanitizer $sanitizer,
        private readonly ValueFormat $valueFormat,
        private readonly EmailAddress $emailValidator
    ) {
    }

    /**
     * Validate.
     *
     * @param FieldList $fields
     * @param mixed $values The "values" object of the request body
     * @param mixed $consent
     * @return PayloadResult
     */
    public function validate(FieldList $fields, mixed $values, mixed $consent): PayloadResult
    {
        $values = is_array($values) ? $values : [];
        $payload = [];
        $errors = [];
        foreach ($fields as $field) {
            $type = $field->getFieldType();
            if ($type === null) {
                continue;
            }
            [$value, $error] = $type === FieldType::CheckboxGroup
                ? $this->groupValue($field, $values[$field->name] ?? [])
                : $this->singleValue($field, $type, $values[$field->name] ?? '');
            if ($error !== null) {
                $errors[$field->name] = $error;
                continue;
            }
            $payload[] = ['name' => $field->name, 'label' => $field->label ?: $field->name, 'type' => $field->type,
                'value' => $value];
        }
        if ($consent !== true && $consent !== '1' && $consent !== 1) {
            $errors['consent'] = (string) __('Please accept to continue.');
        }
        if (!$errors && strlen((string) json_encode($payload)) > self::MAX_PAYLOAD_BYTES) {
            $errors['form'] = (string) __('The submitted data is too large.');
        }

        return new PayloadResult($errors ? [] : $payload, $errors);
    }

    /**
     * Value and error of a checkbox group: a list of option values.
     *
     * @param Field $field
     * @param mixed $raw
     * @return array{0: string[], 1: string|null}
     */
    private function groupValue(Field $field, mixed $raw): array
    {
        if ($raw === '' || $raw === null) {
            $raw = [];
        }
        if (!is_array($raw) || count($raw) > count($field->options)) {
            return [[], (string) __('Please select a valid option.')];
        }
        $selected = [];
        foreach ($raw as $item) {
            $item = $this->sanitizer->clean($item);
            if ($item === null || !in_array($item, $field->getOptionValues(), true)) {
                return [[], (string) __('Please select a valid option.')];
            }
            $selected[$item] = true;
        }
        // Option order, not click order.
        $values = array_values(array_filter(
            $field->getOptionValues(),
            static fn (string $value): bool => isset($selected[$value])
        ));
        if ($values === [] && $field->required) {
            return [[], (string) __('This is a required field.')];
        }

        return [$values, null];
    }

    /**
     * Value and error of a single-value field.
     *
     * @param Field $field
     * @param FieldType $type
     * @param mixed $raw
     * @return array{0: string, 1: string|null}
     */
    private function singleValue(Field $field, FieldType $type, mixed $raw): array
    {
        if ($type === FieldType::Checkbox) {
            $value = in_array($raw, [true, 1, '1', 'on', 'true'], true) ? '1' : '';
            return [$value, $value === '' && $field->required ? (string) __('This is a required field.') : null];
        }
        $value = $this->sanitizer->clean($raw, $type === FieldType::Textarea);
        if ($value === null) {
            return ['', (string) __('Please enter a valid value.')];
        }
        if ($value === '') {
            return ['', $field->required ? (string) __('This is a required field.') : null];
        }
        $error = $this->checkValue($field, $type, $value);
        if ($error === null && $type === FieldType::Currency) {
            $value = number_format((float) $value, 2, '.', '');
        }

        return [$value, $error];
    }

    /**
     * First problem of a non-empty value, or null.
     *
     * @param Field $field
     * @param FieldType $type
     * @param string $value
     * @return string|null
     */
    private function checkValue(Field $field, FieldType $type, string $value): ?string
    {
        if ($type->hasOptions()) {
            return in_array($value, $field->getOptionValues(), true)
                ? null
                : (string) __('Please select a valid option.');
        }
        if ($type->isText()) {
            $length = mb_strlen($value);
            if ($length > $field->getEffectiveMaxLength()) {
                return (string) __('Please enter at most %1 characters.', $field->getEffectiveMaxLength());
            }
            if ($field->minLength !== null && $length < $field->minLength) {
                return (string) __('Please enter at least %1 characters.', $field->minLength);
            }
            $format = $field->getTextFormat();
            $isEmail = $type === FieldType::Email || $format === TextFormat::Email;
            if ($isEmail && !$this->emailValidator->isValid($value)) {
                return (string) __('Please enter a valid email address.');
            }
            if (($type === FieldType::Tel || $format === TextFormat::Phone) && !$this->valueFormat->isPhone($value)) {
                return (string) __('Please enter a valid phone number.');
            }
            if ($field->pattern !== null && !$this->valueFormat->matchesPattern($field->pattern, $value)) {
                return (string) __('Please match the requested format.');
            }

            return null;
        }
        if ($type->isNumeric()) {
            if (!$this->valueFormat->isDecimal($value, $type === FieldType::Currency ? 2 : null)) {
                return $type === FieldType::Currency
                    ? (string) __('Please enter an amount with at most 2 decimals.')
                    : (string) __('Please enter a valid number.');
            }

            return $this->checkRange($field, (float) $value, static fn (string $limit): float => (float) $limit);
        }
        if ($type === FieldType::Date) {
            if (!$this->valueFormat->isIsoDate($value)) {
                return (string) __('Please enter a valid date.');
            }

            return $this->checkRange($field, $value, static fn (string $limit): string => $limit);
        }

        return null;
    }

    /**
     * Min/max check for numbers and ISO dates (ISO dates compare as strings).
     *
     * @param Field $field
     * @param float|string $value
     * @param callable $cast Turns a min/max setting into the value's type
     * @return string|null
     */
    private function checkRange(Field $field, float|string $value, callable $cast): ?string
    {
        if ($field->min !== null && $value < $cast($field->min)) {
            return (string) __('Please enter a value of at least %1.', $field->min);
        }
        if ($field->max !== null && $value > $cast($field->max)) {
            return (string) __('Please enter a value of at most %1.', $field->max);
        }

        return null;
    }
}
