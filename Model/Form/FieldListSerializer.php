<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Form;

use PerfCommerce\Forms\Api\Data\FieldWidth;

/**
 * Builds field lists from stored JSON or posted/declared rows, and back to JSON (DECISIONS D1).
 *
 * Values are trimmed and cast ('' becomes null), not validated: FieldValidator reports problems, so a form with
 * errors can be shown again as entered.
 */
class FieldListSerializer
{
    /**
     * Build from rows (stored JSON rows, admin rows or a definition in code).
     *
     * @param array<int|string,mixed> $rows
     * @return FieldList
     */
    public function fromArray(array $rows): FieldList
    {
        $fields = [];
        foreach ($rows as $row) {
            if (is_array($row)) {
                $fields[] = $this->field($row);
            }
        }

        return new FieldList($fields);
    }

    /**
     * Build from the JSON column; invalid JSON gives an empty list.
     *
     * @param string|null $json
     * @return FieldList
     */
    public function fromJson(?string $json): FieldList
    {
        if ($json === null || $json === '') {
            return new FieldList();
        }
        try {
            $rows = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return new FieldList();
        }

        return is_array($rows) ? $this->fromArray($rows) : new FieldList();
    }

    /**
     * JSON for storage.
     *
     * @param FieldList $fields
     * @return string
     */
    public function toJson(FieldList $fields): string
    {
        return $fields->toJson();
    }

    /**
     * One field from a row; options sorted by position.
     *
     * @param array<string,mixed> $row
     * @return Field
     */
    public function field(array $row): Field
    {
        $options = [];
        foreach (is_array($row[Field::OPTIONS] ?? null) ? $row[Field::OPTIONS] : [] as $option) {
            if (is_array($option)) {
                $options[] = new FieldOption(
                    trim((string) ($option['label'] ?? '')),
                    trim((string) ($option['value'] ?? '')),
                    (int) ($option['position'] ?? 0)
                );
            }
        }
        usort($options, static fn (FieldOption $a, FieldOption $b): int => $a->position <=> $b->position);

        return new Field(
            strtolower(trim((string) ($row[Field::NAME] ?? ''))),
            trim((string) ($row[Field::LABEL] ?? '')),
            trim((string) ($row[Field::TYPE] ?? '')),
            $this->bool($row[Field::REQUIRED] ?? false),
            $this->nullableString($row[Field::PLACEHOLDER] ?? null),
            $this->nullableString($row[Field::DEFAULT_VALUE] ?? null),
            $this->nullableString($row[Field::MIN] ?? null),
            $this->nullableString($row[Field::MAX] ?? null),
            $this->nullableInt($row[Field::MIN_LENGTH] ?? null),
            $this->nullableInt($row[Field::MAX_LENGTH] ?? null),
            $this->nullableString($row[Field::PATTERN] ?? null),
            trim((string) ($row[Field::FORMAT] ?? '')),
            $this->nullableString($row[Field::CSS_CLASS] ?? null),
            trim((string) ($row[Field::WIDTH] ?? '')) ?: FieldWidth::Full->value,
            (int) ($row[Field::POSITION] ?? 0),
            $this->bool($row[Field::ALLOW_PREFILL] ?? false),
            $options
        );
    }

    /**
     * Trimmed string or null.
     *
     * @param mixed $value
     * @return string|null
     */
    private function nullableString(mixed $value): ?string
    {
        if ($value === null || is_array($value) || is_object($value)) {
            return null;
        }
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * Int or null ('' and non-numeric values become null).
     *
     * @param mixed $value
     * @return int|null
     */
    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }

        return (int) $value;
    }

    /**
     * Boolean from a JSON bool, a posted "0"/"1" or a layout XML "true"/"false".
     *
     * @param mixed $value
     * @return bool
     */
    private function bool(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
