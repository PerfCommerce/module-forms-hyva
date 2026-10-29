<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Unit\Model\Form;

use Magento\Framework\Phrase;
use PerfCommerce\Forms\Model\Form\Field;
use PerfCommerce\Forms\Model\Form\FieldList;
use PerfCommerce\Forms\Model\Form\FieldOption;
use PerfCommerce\Forms\Model\Form\FieldValidator;
use PerfCommerce\Forms\Model\Form\ValueFormat;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(FieldValidator::class)]
class FieldValidatorTest extends TestCase
{
    #[Test]
    public function acceptsAWellFormedFieldOfEveryType(): void
    {
        $options = [new FieldOption('One', 'one'), new FieldOption('Two', 'two')];
        $fields = new FieldList([
            new Field('name', 'Name', 'text', true, 'Jane', minLength: 2, maxLength: 80, pattern: '[\p{L} .-]+'),
            new Field('email', 'Email', 'email', true),
            new Field('phone', 'Phone', 'tel'),
            new Field('amount', 'Amount', 'currency', min: '0', max: '9999.99', defaultValue: '10'),
            new Field('count', 'Count', 'number', min: '-5', max: '5'),
            new Field('message', 'Message', 'textarea', maxLength: 5000),
            new Field('topic', 'Topic', 'select', defaultValue: 'two', options: $options),
            new Field('size', 'Size', 'radio', options: $options),
            new Field('agree', 'Agree', 'checkbox', defaultValue: '1'),
            new Field('tags', 'Tags', 'checkbox_group', defaultValue: 'one,two', options: $options),
            new Field('source', '', 'hidden', defaultValue: 'landing'),
            new Field('day', 'Day', 'date', min: '2026-01-01', max: '2026-12-31', defaultValue: '2026-06-01'),
            new Field('code', 'Code', 'text', format: 'phone', width: 'half'),
        ]);

        self::assertSame([], $this->messages($fields));
    }

    #[Test]
    public function requiresAtLeastOneField(): void
    {
        self::assertSame(['Add at least one field.'], $this->messages(new FieldList()));
    }

    /**
     * @return array<string, array{Field, string}>
     */
    public static function invalidFields(): array
    {
        $opt = [new FieldOption('A', 'a')];

        return [
            'name with uppercase or dash' => [new Field('first-name', 'X', 'text'), 'the name may contain only'],
            'reserved name' => [new Field('consent', 'X', 'text'), 'is reserved'],
            'unknown type' => [new Field('a', 'A', 'file'), '"file" is not a valid field type.'],
            'missing label' => [new Field('a', '', 'text'), 'the label is required.'],
            'bad width' => [new Field('a', 'A', 'text', width: 'third'), 'not a valid width'],
            'quote in css class' => [new Field('a', 'A', 'text', cssClass: 'x" onclick="y'), 'CSS classes'],
            'choice without options' => [new Field('a', 'A', 'select'), 'add at least one option.'],
            'option without value' => [new Field('a', 'A', 'radio', options: [new FieldOption('A', '')]),
                'option 1 needs a label and a value.'],
            'duplicate option value' => [new Field('a', 'A', 'select', options: [...$opt, new FieldOption('B', 'a')]),
                'the option value "a" is used more than once.'],
            'comma in checkbox group value' => [new Field(
                'a',
                'A',
                'checkbox_group',
                options: [new FieldOption('A', 'a,b')]
            ), 'can\'t contain commas'],
            'range on text' => [new Field('a', 'A', 'text', min: '1'), 'only apply to number, currency and date'],
            'non-numeric max' => [new Field('a', 'A', 'number', max: '1,5'), 'the maximum must be a number'],
            'non-ISO date min' => [new Field('a', 'A', 'date', min: '01.01.2026'), 'the minimum must be a date'],
            'min above max' => [new Field('a', 'A', 'currency', min: '10', max: '2'), 'greater than the maximum.'],
            'date min after max' => [new Field('a', 'A', 'date', min: '2026-02-01', max: '2026-01-01'),
                'greater than the maximum.'],
            'length on select' => [new Field('a', 'A', 'select', maxLength: 3, options: $opt), 'length limits'],
            'format on email' => [new Field('a', 'A', 'email', format: 'phone'), 'only applies to text fields'],
            'max length above cap' => [new Field('a', 'A', 'text', maxLength: 256), 'between 1 and 255'],
            'min length above max length' => [new Field('a', 'A', 'textarea', minLength: 10, maxLength: 5),
                'minimum length is greater'],
            'broken pattern' => [new Field('a', 'A', 'text', pattern: '([a-z'), 'not a valid regular expression'],
            'default not an option' => [new Field('a', 'A', 'select', defaultValue: 'z', options: $opt),
                'the default value "z" is not one of the option values.'],
            'checkbox default' => [new Field('a', 'A', 'checkbox', defaultValue: 'yes'), '1 (checked) or 0'],
            'date default' => [new Field('a', 'A', 'date', defaultValue: 'tomorrow'), 'date as YYYY-MM-DD'],
            'number default' => [new Field('a', 'A', 'number', defaultValue: 'ten'), 'must be a number'],
        ];
    }

    #[Test]
    #[DataProvider('invalidFields')]
    public function reportsInvalidSettingsWithTheFieldPrefix(Field $field, string $expected): void
    {
        $messages = $this->messages(new FieldList([$field]));

        self::assertNotEmpty($messages);
        self::assertStringStartsWith('Field 1 (', $messages[0]);
        self::assertStringContainsString($expected, implode("\n", $messages));
    }

    #[Test]
    public function reportsDuplicateNamesAndEveryProblemAtOnce(): void
    {
        $messages = $this->messages(new FieldList([
            new Field('email', 'Email', 'email'),
            new Field('email', '', 'select', position: 1),
        ]));

        self::assertSame([
            'Field 2 (email): the label is required.',
            'Field 2 (email): add at least one option.',
            'Field 2 (email): the name "email" is used more than once.',
        ], $messages);
    }

    /**
     * @param FieldList $fields
     * @return string[]
     */
    private function messages(FieldList $fields): array
    {
        return array_map(
            static fn (Phrase $phrase): string => (string) $phrase,
            (new FieldValidator(new ValueFormat()))->validate($fields)
        );
    }
}
