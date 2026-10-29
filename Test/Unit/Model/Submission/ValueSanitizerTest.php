<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Unit\Model\Submission;

use PerfCommerce\Forms\Model\Submission\ValueSanitizer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ValueSanitizer::class)]
class ValueSanitizerTest extends TestCase
{
    #[Test]
    public function trimsAndRemovesControlCharactersFromSingleLineValues(): void
    {
        $sanitizer = new ValueSanitizer();

        self::assertSame("Jane  Doe", $sanitizer->clean(" Jane\n\x00Doe\t "));
        // HTML is stored as typed and escaped on output.
        self::assertSame('<b>kept</b>', $sanitizer->clean('<b>kept</b>'));
        self::assertSame('42', $sanitizer->clean(42));
        self::assertSame('1.5', $sanitizer->clean(1.5));
        self::assertSame('', $sanitizer->clean(null));
        self::assertSame('1', $sanitizer->clean(true));
    }

    #[Test]
    public function keepsLineBreaksInMultiLineValues(): void
    {
        self::assertSame(
            "Line 1\nLine 2\n\nLine 3",
            (new ValueSanitizer())->clean("  Line 1\r\nLine 2\r\n\n\n\nLine 3\x07  ", true)
        );
    }

    #[Test]
    public function rejectsArraysObjectsAndInvalidUtf8(): void
    {
        $sanitizer = new ValueSanitizer();

        self::assertNull($sanitizer->clean(['x']));
        self::assertNull($sanitizer->clean(new \stdClass()));
        self::assertNull($sanitizer->clean("\xC3\x28"));
    }
}
