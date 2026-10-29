<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Unit\ViewModel;

use Magento\Directory\Model\Currency;
use Magento\Framework\Escaper;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PerfCommerce\Forms\Model\Form\Field;
use PerfCommerce\Forms\ViewModel\FieldRenderer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(FieldRenderer::class)]
class FieldRendererTest extends TestCase
{
    #[Test]
    public function textFieldsGetLengthLimitsPlaceholderAndAutocomplete(): void
    {
        $renderer = $this->renderer();

        self::assertSame(
            'required aria-required="true" placeholder="Jane &quot;D&quot;" maxlength="60" minlength="2" '
            . 'autocomplete="given-name"',
            $renderer->getInputAttributes(new Field(
                'firstname',
                'First',
                'text',
                true,
                'Jane "D"',
                minLength: 2,
                maxLength: 60
            ))
        );
        self::assertSame('maxlength="255" autocomplete="email"', $renderer->getInputAttributes(
            new Field('work', 'Work', 'email')
        ));
        self::assertSame('maxlength="5000"', $renderer->getInputAttributes(new Field('note', 'Note', 'textarea')));
    }

    #[Test]
    public function numbersCurrencyAndDatesGetRangeStepAndInputMode(): void
    {
        $renderer = $this->renderer();

        self::assertSame(
            'min="0" max="99.5" step="0.01" inputmode="decimal"',
            $renderer->getInputAttributes(new Field('budget', 'Budget', 'currency', min: '0', max: '99.5'))
        );
        self::assertSame(
            'step="any" inputmode="decimal"',
            $renderer->getInputAttributes(new Field('n', 'N', 'number'))
        );
        self::assertSame(
            'min="2026-01-01"',
            $renderer->getInputAttributes(new Field('day', 'Day', 'date', placeholder: 'ignored', min: '2026-01-01'))
        );
        self::assertSame('number', $renderer->getInputType(new Field('budget', 'Budget', 'currency')));
        self::assertSame('date', $renderer->getInputType(new Field('day', 'Day', 'date')));
        self::assertSame('text', $renderer->getInputType(new Field('x', 'X', 'unknown')));
    }

    #[Test]
    public function widthDefaultsAndCurrencySymbol(): void
    {
        $renderer = $this->renderer();

        self::assertSame('sm:col-span-1', $renderer->getWidthClass(new Field('a', 'A', 'text', width: 'half')));
        self::assertSame('sm:col-span-2', $renderer->getWidthClass(new Field('a', 'A', 'text')));
        self::assertSame('€', $renderer->getCurrencySymbol());
        self::assertTrue($renderer->isDefault(new Field('t', 'T', 'checkbox_group', defaultValue: 'a,b'), 'b'));
        self::assertFalse($renderer->isDefault(new Field('t', 'T', 'select', defaultValue: 'a'), 'b'));
    }

    /**
     * @return FieldRenderer
     */
    private function renderer(): FieldRenderer
    {
        $currency = $this->createConfiguredStub(Currency::class, ['getCurrencySymbol' => '€', 'getCode' => 'EUR']);
        $store = $this->createConfiguredStub(Store::class, ['getCurrentCurrency' => $currency]);

        $escaper = $this->createStub(Escaper::class);
        $escaper->method('escapeHtmlAttr')->willReturnCallback(
            static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES)
        );

        return new FieldRenderer(
            $escaper,
            $this->createConfiguredStub(StoreManagerInterface::class, ['getStore' => $store])
        );
    }
}
