<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Form;

use PerfCommerce\Forms\Api\Data\FieldType;

/**
 * The fields of a form, ordered by position (the form's JSON "fields" column, DECISIONS D1).
 *
 * @implements \IteratorAggregate<int, Field>
 */
class FieldList implements \IteratorAggregate, \Countable
{
    /**
     * Names used by the submit request, the fixed fields and the HubSpot context; fields can't use them.
     */
    public const RESERVED_NAMES = [
        'form_key', 'form', 'store_id', 'consent', 'newsletter', 'hutk', 'page_url', 'page_title', 'recaptcha',
        'values', 'pc_website',
    ];

    /**
     * @var Field[]
     */
    private readonly array $fields;

    /**
     * @param Field[] $fields Sorted by position (stable)
     */
    public function __construct(array $fields = [])
    {
        $indexed = [];
        foreach (array_values($fields) as $index => $field) {
            $indexed[] = [$field->position, $index, $field];
        }
        usort($indexed, static fn (array $a, array $b): int => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
        $this->fields = array_column($indexed, 2);
    }

    /**
     * JSON for storage; positions are renumbered 0..n-1 in list order.
     *
     * @return string
     */
    public function toJson(): string
    {
        return json_encode($this->toArray(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Rows in order, positions renumbered.
     *
     * @return array<int, array<string,mixed>>
     */
    public function toArray(): array
    {
        $rows = [];
        foreach ($this->fields as $position => $field) {
            $row = $field->toArray();
            $row[Field::POSITION] = $position;
            foreach ($row[Field::OPTIONS] as $optionPosition => $option) {
                $row[Field::OPTIONS][$optionPosition]['position'] = $optionPosition;
            }
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * All fields in order.
     *
     * @return Field[]
     */
    public function all(): array
    {
        return $this->fields;
    }

    /**
     * The field with this name, or null.
     *
     * @param string $name
     * @return Field|null
     */
    public function get(string $name): ?Field
    {
        foreach ($this->fields as $field) {
            if ($field->name === $name) {
                return $field;
            }
        }

        return null;
    }

    /**
     * Fields of a type, in order.
     *
     * @param FieldType $type
     * @return Field[]
     */
    public function ofType(FieldType $type): array
    {
        return array_values(array_filter(
            $this->fields,
            static fn (Field $field): bool => $field->getFieldType() === $type
        ));
    }

    /**
     * Whether a field of this type exists.
     *
     * @param FieldType $type
     * @return bool
     */
    public function hasType(FieldType $type): bool
    {
        return $this->ofType($type) !== [];
    }

    /**
     * Iterate the fields in order.
     *
     * @return \ArrayIterator<int, Field>
     */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->fields);
    }

    /**
     * @inheritDoc
     */
    public function count(): int
    {
        return count($this->fields);
    }
}
