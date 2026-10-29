<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Api\Data;

use PerfCommerce\Modal\Api\Data\LabeledEnumInterface;

enum FieldType: string implements LabeledEnumInterface
{
    case Text = 'text';
    case Email = 'email';
    case Tel = 'tel';
    case Number = 'number';
    case Currency = 'currency';
    case Textarea = 'textarea';
    case Select = 'select';
    case Radio = 'radio';
    case Checkbox = 'checkbox';
    case CheckboxGroup = 'checkbox_group';
    case Hidden = 'hidden';
    case Date = 'date';

    /**
     * @inheritDoc
     */
    public function label(): string
    {
        return match ($this) {
            self::Text => 'Text',
            self::Email => 'Email',
            self::Tel => 'Phone',
            self::Number => 'Number',
            self::Currency => 'Currency amount',
            self::Textarea => 'Text area',
            self::Select => 'Dropdown',
            self::Radio => 'Radio buttons',
            self::Checkbox => 'Checkbox (single)',
            self::CheckboxGroup => 'Checkbox group',
            self::Hidden => 'Hidden',
            self::Date => 'Date',
        };
    }

    /**
     * Whether the field's value must be one of its configured options.
     *
     * @return bool
     */
    public function hasOptions(): bool
    {
        return in_array($this, [self::Select, self::Radio, self::CheckboxGroup], true);
    }

    /**
     * Whether min/max are numbers (number, currency) — dates have ISO min/max instead.
     *
     * @return bool
     */
    public function isNumeric(): bool
    {
        return $this === self::Number || $this === self::Currency;
    }

    /**
     * Whether min/max apply (numbers and dates).
     *
     * @return bool
     */
    public function hasRange(): bool
    {
        return $this->isNumeric() || $this === self::Date;
    }

    /**
     * Whether the value is free text, so length limits and a pattern apply.
     *
     * @return bool
     */
    public function isText(): bool
    {
        return in_array($this, [self::Text, self::Email, self::Tel, self::Textarea, self::Hidden], true);
    }

    /**
     * Whether the value may be prefilled from the URL or the customer's data (never hidden fields).
     *
     * @return bool
     */
    public function canPrefill(): bool
    {
        return $this !== self::Hidden;
    }

    /**
     * Longest value accepted when the field sets no maximum length.
     *
     * @return int
     */
    public function defaultMaxLength(): int
    {
        return $this === self::Textarea ? 5000 : 255;
    }
}
