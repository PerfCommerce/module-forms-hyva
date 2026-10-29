<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Ui\DataProvider\Form;

use PerfCommerce\Forms\Model\Form\Field;
use PerfCommerce\Forms\Model\Form\FieldList;
use PerfCommerce\Forms\Model\Form\FieldListSerializer;

/**
 * Converts between the form's field list and the admin form's dynamic rows (fields with nested option rows).
 */
class FormFormData
{
    public const FIELDS = 'fields';
    public const FIELDS_POSTED = 'fields_posted';

    /**
     * @param FieldListSerializer $serializer
     */
    public function __construct(
        private readonly FieldListSerializer $serializer
    ) {
    }

    /**
     * Dynamic rows for the admin form: strings for inputs, "0"/"1" for checkboxes, record IDs for the rows.
     *
     * @param FieldList $fields
     * @return array<int, array<string,mixed>>
     */
    public function fieldRows(FieldList $fields): array
    {
        $rows = [];
        foreach ($fields->toArray() as $index => $row) {
            $options = [];
            foreach ($row[Field::OPTIONS] as $optionIndex => $option) {
                $options[] = [
                    'record_id' => $optionIndex,
                    'label' => $option['label'],
                    'value' => $option['value'],
                    'position' => (string) $option['position'],
                ];
            }
            $rows[] = [
                'record_id' => $index,
                Field::NAME => $row[Field::NAME],
                Field::LABEL => $row[Field::LABEL],
                Field::TYPE => $row[Field::TYPE],
                Field::REQUIRED => $row[Field::REQUIRED] ? '1' : '0',
                Field::PLACEHOLDER => (string) $row[Field::PLACEHOLDER],
                Field::DEFAULT_VALUE => (string) $row[Field::DEFAULT_VALUE],
                Field::MIN => (string) $row[Field::MIN],
                Field::MAX => (string) $row[Field::MAX],
                Field::MIN_LENGTH => $row[Field::MIN_LENGTH] === null ? '' : (string) $row[Field::MIN_LENGTH],
                Field::MAX_LENGTH => $row[Field::MAX_LENGTH] === null ? '' : (string) $row[Field::MAX_LENGTH],
                Field::PATTERN => (string) $row[Field::PATTERN],
                Field::FORMAT => $row[Field::FORMAT],
                Field::CSS_CLASS => (string) $row[Field::CSS_CLASS],
                Field::WIDTH => $row[Field::WIDTH],
                Field::POSITION => (string) $row[Field::POSITION],
                Field::ALLOW_PREFILL => $row[Field::ALLOW_PREFILL] ? '1' : '0',
                Field::OPTIONS => $options,
            ];
        }

        return $rows;
    }

    /**
     * Field list from posted rows (ordered by their position; option rows by theirs).
     *
     * @param array<int|string,mixed> $rows
     * @return FieldList
     */
    public function toFieldList(array $rows): FieldList
    {
        $clean = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            unset($row['record_id'], $row['initialize']);
            if (isset($row[Field::OPTIONS]) && is_array($row[Field::OPTIONS])) {
                $row[Field::OPTIONS] = array_values(array_filter(
                    $row[Field::OPTIONS],
                    static fn (mixed $option): bool => is_array($option)
                        && trim((string) ($option['label'] ?? '')) . trim((string) ($option['value'] ?? '')) !== ''
                ));
            }
            $clean[] = $row;
        }

        return $this->serializer->fromArray($clean);
    }
}
