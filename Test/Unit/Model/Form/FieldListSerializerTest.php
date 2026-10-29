<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Unit\Model\Form;

use PerfCommerce\Forms\Api\Data\FieldType;
use PerfCommerce\Forms\Model\Form\Field;
use PerfCommerce\Forms\Model\Form\FieldList;
use PerfCommerce\Forms\Model\Form\FieldListSerializer;
use PerfCommerce\Forms\Model\Form\FieldOption;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(FieldListSerializer::class)]
#[CoversClass(FieldList::class)]
#[CoversClass(Field::class)]
#[CoversClass(FieldOption::class)]
class FieldListSerializerTest extends TestCase
{
    #[Test]
    public function castsPostedRowsAndOrdersFieldsAndOptionsByPosition(): void
    {
        $list = (new FieldListSerializer())->fromArray([
            ['name' => ' Topic ', 'label' => 'Topic', 'type' => 'select', 'required' => '1', 'position' => '5',
                'min_length' => '', 'max_length' => 'abc', 'default_value' => ' b ', 'allow_prefill' => '0',
                'options' => [
                    ['label' => 'B', 'value' => 'b', 'position' => '2'],
                    ['label' => ' A ', 'value' => ' a ', 'position' => '1'],
                    'not an option',
                ]],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'position' => '1', 'allow_prefill' => 'true',
                'placeholder' => '   '],
            'not a row',
        ]);

        self::assertCount(2, $list);
        [$email, $topic] = $list->all();
        self::assertSame('email', $email->name);
        self::assertTrue($email->allowPrefill);
        self::assertNull($email->placeholder);
        self::assertSame('topic', $topic->name);
        self::assertTrue($topic->required);
        self::assertNull($topic->minLength);
        self::assertNull($topic->maxLength);
        self::assertSame('b', $topic->defaultValue);
        self::assertSame(['a', 'b'], $topic->getOptionValues());
        self::assertSame(FieldType::Select, $topic->getFieldType());
        self::assertSame('full', $topic->width);
    }

    #[Test]
    public function roundTripsThroughJsonWithRenumberedPositions(): void
    {
        $serializer = new FieldListSerializer();
        $list = new FieldList([
            new Field('b', 'B', 'radio', position: 9, options: [
                new FieldOption('Y', 'y', 7),
                new FieldOption('X', 'x', 3),
            ]),
            new Field('a', 'A', 'text', true, maxLength: 20, position: 2),
        ]);

        $json = $serializer->toJson($list);
        $rows = json_decode($json, true);

        self::assertSame(['a', 'b'], array_column($rows, 'name'));
        self::assertSame([0, 1], array_column($rows, 'position'));
        self::assertSame([['label' => 'Y', 'value' => 'y', 'position' => 0], ['label' => 'X', 'value' => 'x',
            'position' => 1]], $rows[1]['options']);
        self::assertEquals($serializer->fromJson($json)->toArray(), $serializer->fromArray($rows)->toArray());
        self::assertSame(20, $serializer->fromJson($json)->get('a')?->maxLength);
    }

    #[Test]
    public function invalidJsonGivesAnEmptyList(): void
    {
        $serializer = new FieldListSerializer();

        self::assertCount(0, $serializer->fromJson('{oops'));
        self::assertCount(0, $serializer->fromJson(null));
        self::assertCount(0, $serializer->fromJson('"a string"'));
    }

    #[Test]
    public function listHelpersFindFieldsByNameAndType(): void
    {
        $list = new FieldList([
            new Field('email', 'Email', 'email'),
            new Field('note', 'Note', 'hidden', allowPrefill: true),
            new Field('work_email', 'Work email', 'email', allowPrefill: true, position: 1),
        ]);

        self::assertSame('note', $list->get('note')?->name);
        self::assertNull($list->get('missing'));
        self::assertSame(['email', 'work_email'], array_map(
            static fn (Field $field): string => $field->name,
            $list->ofType(FieldType::Email)
        ));
        self::assertTrue($list->hasType(FieldType::Hidden));
        self::assertFalse($list->hasType(FieldType::Date));
        self::assertFalse($list->get('note')->isPrefillable(), 'hidden fields are never prefilled');
        self::assertTrue($list->get('work_email')?->isPrefillable());
    }

    #[Test]
    public function effectiveMaxLengthIsCappedByTheType(): void
    {
        self::assertSame(255, (new Field('a', 'A', 'text'))->getEffectiveMaxLength());
        self::assertSame(40, (new Field('a', 'A', 'text', maxLength: 40))->getEffectiveMaxLength());
        self::assertSame(255, (new Field('a', 'A', 'text', maxLength: 9000))->getEffectiveMaxLength());
        self::assertSame(5000, (new Field('a', 'A', 'textarea'))->getEffectiveMaxLength());
        $group = new Field('a', 'A', 'checkbox_group', defaultValue: 'x, ,y');
        self::assertSame(['x', 'y'], $group->getDefaultValues());
    }
}
