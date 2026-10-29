<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Unit\Model\Delivery\Email;

use Magento\Framework\App\Config\ScopeConfigInterface;
use PerfCommerce\Forms\Model\Delivery\Email\ValueFormatter;
use PerfCommerce\Forms\Model\Form\Field;
use PerfCommerce\Forms\Model\Form\FieldOption;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ValueFormatter::class)]
class ValueFormatterTest extends TestCase
{
    #[Test]
    public function choicesShowOptionLabelsAndCheckboxesYesOrNo(): void
    {
        $formatter = $this->formatter('en_US');
        $field = new Field('t', 'T', 'checkbox_group', options: [
            new FieldOption('Red', 'r'),
            new FieldOption('Blue', 'b'),
        ]);

        self::assertSame(
            'Red, Blue',
            $formatter->format(['type' => 'checkbox_group', 'value' => ['r', 'b']], $field, 1, null)
        );
        self::assertSame('Blue', $formatter->format(['type' => 'select', 'value' => 'b'], $field, 1, null));
        self::assertSame('gone', $formatter->format(['type' => 'radio', 'value' => 'gone'], $field, 1, null));
        self::assertSame('x', $formatter->format(['type' => 'select', 'value' => 'x'], null, 1, null));
        self::assertSame('Yes', $formatter->format(['type' => 'checkbox', 'value' => '1'], null, 1, null));
        self::assertSame('No', $formatter->format(['type' => 'checkbox', 'value' => ''], null, 1, null));
    }

    #[Test]
    public function datesAndAmountsUseTheStoreLocale(): void
    {
        self::assertSame('Dec 1, 2026', $this->formatter('en_US')->format(
            ['type' => 'date', 'value' => '2026-12-01'],
            null,
            1,
            null
        ));
        self::assertSame('01.12.2026', $this->formatter('de_DE')->format(
            ['type' => 'date', 'value' => '2026-12-01'],
            null,
            1,
            null
        ));
        self::assertSame('€1,234.50', $this->formatter('en_US')->format(
            ['type' => 'currency', 'value' => '1234.50'],
            null,
            1,
            'EUR'
        ));
        self::assertSame("1.234,50\u{a0}€", $this->formatter('de_DE')->format(
            ['type' => 'currency', 'value' => '1234.50'],
            null,
            1,
            'EUR'
        ));
        $formatter = $this->formatter('en_US');
        self::assertSame('9.5', $formatter->format(['type' => 'currency', 'value' => '9.5'], null, 1, null));
        self::assertSame('', $formatter->format(['type' => 'date', 'value' => ''], null, 1, null));
        self::assertSame('plain', $formatter->format(['type' => 'text', 'value' => 'plain'], null, 1, null));
    }

    /**
     * @param string $locale
     * @return ValueFormatter
     */
    private function formatter(string $locale): ValueFormatter
    {
        return new ValueFormatter($this->createConfiguredStub(ScopeConfigInterface::class, ['getValue' => $locale]));
    }
}
