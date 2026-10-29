<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Unit\Ui\DataProvider\Form;

use PerfCommerce\Forms\Model\Form\Field;
use PerfCommerce\Forms\Model\Form\FieldList;
use PerfCommerce\Forms\Model\Form\FieldListSerializer;
use PerfCommerce\Forms\Model\Form\FieldOption;
use PerfCommerce\Forms\Ui\DataProvider\Form\FormFormData;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(FormFormData::class)]
class FormFormDataTest extends TestCase
{
    #[Test]
    public function fieldRowsAreFormValuesWithRecordIds(): void
    {
        $rows = (new FormFormData(new FieldListSerializer()))->fieldRows(new FieldList([
            new Field(
                'topic',
                'Topic',
                'select',
                true,
                minLength: null,
                position: 3,
                options: [new FieldOption('B', 'b', 4), new FieldOption('A', 'a', 1)]
            ),
        ]));

        self::assertSame(0, $rows[0]['record_id']);
        self::assertSame('1', $rows[0]['required']);
        self::assertSame('0', $rows[0]['allow_prefill']);
        self::assertSame('', $rows[0]['min_length']);
        self::assertSame('0', $rows[0]['position']);
        self::assertSame([
            ['record_id' => 0, 'label' => 'B', 'value' => 'b', 'position' => '0'],
            ['record_id' => 1, 'label' => 'A', 'value' => 'a', 'position' => '1'],
        ], $rows[0]['options']);
    }

    #[Test]
    public function postedRowsBecomeAFieldListInDragOrderWithoutEmptyOptionRows(): void
    {
        $list = (new FormFormData(new FieldListSerializer()))->toFieldList([
            '7' => ['record_id' => '7', 'name' => 'second', 'label' => 'Second', 'type' => 'text', 'position' => '2',
                'initialize' => 'true'],
            '3' => ['record_id' => '3', 'name' => 'first', 'label' => 'First', 'type' => 'radio', 'position' => '1',
                'options' => [
                    ['record_id' => '0', 'label' => '', 'value' => ' ', 'position' => '1'],
                    ['record_id' => '1', 'label' => 'Yes', 'value' => 'yes', 'position' => '0'],
                ]],
        ]);

        self::assertSame(['first', 'second'], array_map(static fn (Field $f): string => $f->name, $list->all()));
        self::assertSame(['yes'], $list->get('first')?->getOptionValues());
    }

    #[Test]
    public function rowsRoundTrip(): void
    {
        $formData = new FormFormData(new FieldListSerializer());
        $list = new FieldList([
            new Field(
                'amount',
                'Amount',
                'currency',
                true,
                '0.00',
                '5',
                '1',
                '100',
                null,
                null,
                null,
                '',
                'pc-x',
                'half',
                0,
                true
            ),
            new Field('tags', 'Tags', 'checkbox_group', position: 1, options: [new FieldOption('X', 'x')]),
        ]);

        self::assertEquals($list->toArray(), $formData->toFieldList($formData->fieldRows($list))->toArray());
    }
}
