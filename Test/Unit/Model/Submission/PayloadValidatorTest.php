<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Unit\Model\Submission;

use Magento\Framework\Validator\EmailAddress;
use PerfCommerce\Forms\Model\Form\Field;
use PerfCommerce\Forms\Model\Form\FieldList;
use PerfCommerce\Forms\Model\Form\FieldOption;
use PerfCommerce\Forms\Model\Form\ValueFormat;
use PerfCommerce\Forms\Model\Submission\PayloadResult;
use PerfCommerce\Forms\Model\Submission\PayloadValidator;
use PerfCommerce\Forms\Model\Submission\ValueSanitizer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(PayloadValidator::class)]
#[CoversClass(PayloadResult::class)]
class PayloadValidatorTest extends TestCase
{
    #[Test]
    public function acceptsValidValuesInFieldOrderDropsUnknownKeysAndNormalises(): void
    {
        $result = $this->validate([
            'is_admin' => '1',
            'message' => "Hi\r\nthere ",
            'name' => ' Jane ',
            'email' => 'jane@example.com',
            'amount' => '12.5',
            'tags' => ['y', 'x'],
            'agree' => true,
            'day' => '2026-03-01',
        ]);

        self::assertTrue($result->isValid(), json_encode($result->errors));
        self::assertSame(
            ['name', 'email', 'phone', 'amount', 'qty', 'topic', 'size', 'tags', 'agree', 'day', 'message', 'ref',
                'source'],
            array_column($result->payload, 'name')
        );
        $values = array_column($result->payload, 'value', 'name');
        self::assertSame('Jane', $values['name']);
        self::assertSame('12.50', $values['amount']);
        self::assertSame(['x', 'y'], $values['tags'], 'option order, not click order');
        self::assertSame('1', $values['agree']);
        self::assertSame("Hi\nthere", $values['message']);
        self::assertSame('', $values['phone']);
        self::assertSame('Amount', $result->payload[3]['label']);
        self::assertSame('source', $result->payload[12]['label'], 'hidden fields without label use the name');
        self::assertArrayNotHasKey('is_admin', $values);
    }

    /**
     * @return array<string, array{array<string,mixed>, string, string}>
     */
    public static function invalidValues(): array
    {
        return [
            'missing required' => [['name' => ''], 'name', 'This is a required field.'],
            'array for text' => [['name' => ['x']], 'name', 'Please enter a valid value.'],
            'too long' => [['name' => str_repeat('a', 41)], 'name', 'at most 40 characters'],
            'too short' => [['name' => 'J'], 'name', 'at least 2 characters'],
            'bad email' => [['email' => 'jane@'], 'email', 'valid email address'],
            'bad phone' => [['phone' => '12'], 'phone', 'valid phone number'],
            'three decimals' => [['amount' => '1.234'], 'amount', 'at most 2 decimals'],
            'below min' => [['amount' => '-1'], 'amount', 'at least 0'],
            'not a number' => [['qty' => '1e3'], 'qty', 'valid number'],
            'above max' => [['qty' => '11'], 'qty', 'at most 10'],
            'unknown option' => [['topic' => 'z'], 'topic', 'valid option'],
            'unknown radio' => [['size' => 'xl'], 'size', 'valid option'],
            'unknown group value' => [['tags' => ['x', 'evil']], 'tags', 'valid option'],
            'group as string' => [['tags' => 'x'], 'tags', 'valid option'],
            'required checkbox' => [['agree' => false], 'agree', 'required'],
            'impossible date' => [['day' => '2026-02-30'], 'day', 'valid date'],
            'date after max' => [['day' => '2027-01-01'], 'day', 'at most 2026-12-31'],
            'pattern' => [['ref' => 'AB12'], 'ref', 'requested format'],
            'invalid utf-8' => [['message' => "\xC3\x28"], 'message', 'valid value'],
        ];
    }

    /**
     * @param array<string,mixed> $override
     * @param string $field
     * @param string $expected
     */
    #[Test]
    #[DataProvider('invalidValues')]
    public function rejectsInvalidValuesAtTheirField(array $override, string $field, string $expected): void
    {
        $result = $this->validate($override);

        self::assertFalse($result->isValid());
        self::assertSame([], $result->payload);
        self::assertArrayHasKey($field, $result->errors);
        self::assertStringContainsString($expected, $result->errors[$field]);
    }

    #[Test]
    public function consentIsRequiredAndValuesMustBeAnObject(): void
    {
        $validator = $this->validator();

        self::assertSame(
            ['consent' => 'Please accept to continue.'],
            $validator->validate($this->fields(), $this->valid(), false)->errors
        );
        self::assertArrayHasKey('name', $validator->validate($this->fields(), 'not an object', true)->errors);
    }

    #[Test]
    public function rejectsOversizedPayloads(): void
    {
        $fields = new FieldList(array_map(
            static fn (int $i): Field => new Field('t' . $i, 'T', 'textarea', position: $i),
            range(1, 14)
        ));
        $names = array_map(static fn (int $i): string => 't' . $i, range(1, 14));
        $values = array_fill_keys($names, str_repeat('x', 5000));

        self::assertSame(
            ['form' => 'The submitted data is too large.'],
            $this->validator()->validate($fields, $values, true)->errors
        );
    }

    /**
     * Validate the valid values with overrides.
     *
     * @param array<string,mixed> $override
     * @return PayloadResult
     */
    private function validate(array $override): PayloadResult
    {
        return $this->validator()->validate($this->fields(), array_replace($this->valid(), $override), true);
    }

    /**
     * @return array<string,mixed>
     */
    private function valid(): array
    {
        return ['name' => 'Jane', 'email' => 'jane@example.com', 'message' => 'Hello', 'agree' => '1'];
    }

    /**
     * @return FieldList
     */
    private function fields(): FieldList
    {
        $options = [new FieldOption('X', 'x'), new FieldOption('Y', 'y')];

        return new FieldList([
            new Field('name', 'Name', 'text', true, minLength: 2, maxLength: 40, position: 0),
            new Field('email', 'Email', 'email', true, position: 1),
            new Field('phone', 'Phone', 'tel', position: 2),
            new Field('amount', 'Amount', 'currency', min: '0', position: 3),
            new Field('qty', 'Qty', 'number', max: '10', position: 4),
            new Field('topic', 'Topic', 'select', options: $options, position: 5),
            new Field('size', 'Size', 'radio', options: $options, position: 6),
            new Field('tags', 'Tags', 'checkbox_group', options: $options, position: 7),
            new Field('agree', 'Agree', 'checkbox', true, position: 8),
            new Field('day', 'Day', 'date', max: '2026-12-31', position: 9),
            new Field('message', 'Message', 'textarea', true, position: 10),
            new Field('ref', 'Ref', 'text', pattern: '[A-Z]{2}\d{4}', position: 11),
            new Field('source', '', 'hidden', position: 12),
        ]);
    }

    /**
     * @return PayloadValidator
     */
    private function validator(): PayloadValidator
    {
        return new PayloadValidator(new ValueSanitizer(), new ValueFormat(), new EmailAddress());
    }
}
