<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Form;

use PerfCommerce\Forms\Api\Data\FieldType;
use PerfCommerce\Forms\Api\Data\TextFormat;

/**
 * One configured field of a form (an entry of the form's JSON "fields" column, DECISIONS D1).
 *
 * Built by FieldListSerializer (values trimmed, not validated); FieldValidator reports what's wrong, so a form with
 * errors can be shown again.
 */
class Field
{
    public const NAME = 'name';
    public const LABEL = 'label';
    public const TYPE = 'type';
    public const REQUIRED = 'required';
    public const PLACEHOLDER = 'placeholder';
    public const DEFAULT_VALUE = 'default_value';
    public const MIN = 'min';
    public const MAX = 'max';
    public const MIN_LENGTH = 'min_length';
    public const MAX_LENGTH = 'max_length';
    public const PATTERN = 'pattern';
    public const FORMAT = 'format';
    public const CSS_CLASS = 'css_class';
    public const WIDTH = 'width';
    public const POSITION = 'position';
    public const ALLOW_PREFILL = 'allow_prefill';
    public const OPTIONS = 'options';

    /**
     * @param string $name
     * @param string $label
     * @param string $type FieldType value (kept as a string so an invalid type can be reported)
     * @param bool $required
     * @param string|null $placeholder
     * @param string|null $defaultValue For checkbox groups: option values separated by commas
     * @param string|null $min Number, or ISO date (Y-m-d) for date fields
     * @param string|null $max Number, or ISO date (Y-m-d) for date fields
     * @param int|null $minLength
     * @param int|null $maxLength
     * @param string|null $pattern Regular expression the whole value must match (without delimiters)
     * @param string $format TextFormat value, for text fields
     * @param string|null $cssClass
     * @param string $width FieldWidth value
     * @param int $position
     * @param bool $allowPrefill
     * @param FieldOption[] $options
     */
    public function __construct(
        public readonly string $name,
        public readonly string $label,
        public readonly string $type,
        public readonly bool $required = false,
        public readonly ?string $placeholder = null,
        public readonly ?string $defaultValue = null,
        public readonly ?string $min = null,
        public readonly ?string $max = null,
        public readonly ?int $minLength = null,
        public readonly ?int $maxLength = null,
        public readonly ?string $pattern = null,
        public readonly string $format = '',
        public readonly ?string $cssClass = null,
        public readonly string $width = 'full',
        public readonly int $position = 0,
        public readonly bool $allowPrefill = false,
        public readonly array $options = []
    ) {
    }

    /**
     * Row for JSON storage.
     *
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return [
            self::NAME => $this->name,
            self::LABEL => $this->label,
            self::TYPE => $this->type,
            self::REQUIRED => $this->required,
            self::PLACEHOLDER => $this->placeholder,
            self::DEFAULT_VALUE => $this->defaultValue,
            self::MIN => $this->min,
            self::MAX => $this->max,
            self::MIN_LENGTH => $this->minLength,
            self::MAX_LENGTH => $this->maxLength,
            self::PATTERN => $this->pattern,
            self::FORMAT => $this->format,
            self::CSS_CLASS => $this->cssClass,
            self::WIDTH => $this->width,
            self::POSITION => $this->position,
            self::ALLOW_PREFILL => $this->allowPrefill,
            self::OPTIONS => array_map(static fn (FieldOption $option): array => $option->toArray(), $this->options),
        ];
    }

    /**
     * The type as an enum; null when the stored type is unknown.
     *
     * @return FieldType|null
     */
    public function getFieldType(): ?FieldType
    {
        return FieldType::tryFrom($this->type);
    }

    /**
     * The text format check; None when unknown.
     *
     * @return TextFormat
     */
    public function getTextFormat(): TextFormat
    {
        return TextFormat::tryFrom($this->format) ?? TextFormat::None;
    }

    /**
     * Option values in order.
     *
     * @return string[]
     */
    public function getOptionValues(): array
    {
        return array_map(static fn (FieldOption $option): string => $option->value, $this->options);
    }

    /**
     * Effective maximum length: the configured one, or the type's default.
     *
     * @return int
     */
    public function getEffectiveMaxLength(): int
    {
        $default = $this->getFieldType()?->defaultMaxLength() ?? 255;

        return $this->maxLength !== null && $this->maxLength > 0 ? min($this->maxLength, $default) : $default;
    }

    /**
     * Default values of a checkbox group (comma separated in the definition).
     *
     * @return string[]
     */
    public function getDefaultValues(): array
    {
        if ($this->defaultValue === null) {
            return [];
        }

        return array_values(array_filter(
            array_map('trim', explode(',', $this->defaultValue)),
            static fn (string $value): bool => $value !== ''
        ));
    }

    /**
     * Whether the value may be prefilled (setting on, and never for hidden fields).
     *
     * @return bool
     */
    public function isPrefillable(): bool
    {
        return $this->allowPrefill && ($this->getFieldType()?->canPrefill() ?? false);
    }
}
