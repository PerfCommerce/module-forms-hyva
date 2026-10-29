<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Unit\Model\Form;

use PerfCommerce\Forms\Model\Form\ValueFormat;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ValueFormat::class)]
class ValueFormatTest extends TestCase
{
    /**
     * @return array<string, array{string, int|null, bool}>
     */
    public static function decimals(): array
    {
        return [
            'integer' => ['12', null, true],
            'negative' => ['-3.5', null, true],
            'two decimals' => ['9.99', 2, true],
            'three decimals, max two' => ['9.999', 2, false],
            'comma' => ['9,99', null, false],
            'thousands' => ['1 000', null, false],
            'exponent' => ['1e5', null, false],
            'empty' => ['', null, false],
            'dot only' => ['.5', null, false],
        ];
    }

    #[Test]
    #[DataProvider('decimals')]
    public function recognisesPlainDecimals(string $value, ?int $maxDecimals, bool $expected): void
    {
        self::assertSame($expected, (new ValueFormat())->isDecimal($value, $maxDecimals));
    }

    #[Test]
    public function acceptsOnlyRealIsoDates(): void
    {
        $format = new ValueFormat();

        self::assertTrue($format->isIsoDate('2026-02-28'));
        self::assertTrue($format->isIsoDate('2028-02-29'));
        self::assertFalse($format->isIsoDate('2026-02-30'));
        self::assertFalse($format->isIsoDate('2026-2-3'));
        self::assertFalse($format->isIsoDate('28.02.2026'));
        self::assertFalse($format->isIsoDate('2026-02-28T10:00'));
    }

    #[Test]
    public function recognisesPhoneNumbers(): void
    {
        $format = new ValueFormat();

        self::assertTrue($format->isPhone('+49 (0)30 123 456'));
        self::assertTrue($format->isPhone('030/123-45.6'));
        self::assertFalse($format->isPhone('12-3'));
        self::assertFalse($format->isPhone('call me'));
        self::assertFalse($format->isPhone('+++ +++'));
    }

    #[Test]
    public function patternsMustMatchTheWholeValueAndCompile(): void
    {
        $format = new ValueFormat();

        self::assertTrue($format->matchesPattern('[A-Z]{2}\d{4}', 'AB1234'));
        self::assertFalse($format->matchesPattern('[A-Z]{2}\d{4}', 'xAB1234'), 'anchored at the start');
        self::assertFalse($format->matchesPattern('[A-Z]{2}\d{4}', 'AB12345'), 'anchored at the end');
        self::assertTrue($format->matchesPattern('a|b', 'b'), 'alternation is grouped before anchoring');
        self::assertTrue($format->matchesPattern('\p{L}+', 'Grüße'), 'Unicode mode');
        self::assertFalse($format->isValidPattern('([a-z'));
        self::assertFalse($format->matchesPattern('([a-z', 'a'));
        self::assertTrue($format->isValidPattern('~#/'), 'delimiter characters need no escaping');
    }
}
