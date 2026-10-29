<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Form;

/**
 * Format checks shared by the admin validation (field settings) and the submission validation (values).
 */
class ValueFormat
{
    private const DECIMAL = '/^-?\d{1,12}(\.\d+)?$/';
    private const PHONE = '/^\+?[0-9 ().\/-]{5,32}$/';

    /**
     * A plain decimal number ("12", "-3.5"), at most $maxDecimals decimals when given. No thousands separators.
     *
     * @param string $value
     * @param int|null $maxDecimals
     * @return bool
     */
    public function isDecimal(string $value, ?int $maxDecimals = null): bool
    {
        if (!preg_match(self::DECIMAL, $value, $matches)) {
            return false;
        }

        return $maxDecimals === null || strlen(ltrim($matches[1] ?? '', '.')) <= $maxDecimals;
    }

    /**
     * A real calendar date in ISO format (Y-m-d).
     *
     * @param string $value
     * @return bool
     */
    public function isIsoDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }

    /**
     * A phone number: digits with an optional leading +, spaces, brackets, dots, dashes or slashes; at least 5 digits.
     *
     * @param string $value
     * @return bool
     */
    public function isPhone(string $value): bool
    {
        return (bool) preg_match(self::PHONE, $value) && preg_match_all('/\d/', $value) >= 5;
    }

    /**
     * PCRE for an admin pattern: the whole value must match, Unicode mode.
     *
     * @param string $pattern Without delimiters or anchors
     * @return string
     */
    public function toRegex(string $pattern): string
    {
        return "\x01^(?:" . str_replace("\x01", '', $pattern) . ")$\x01u";
    }

    /**
     * Whether the admin pattern compiles.
     *
     * @param string $pattern
     * @return bool
     */
    public function isValidPattern(string $pattern): bool
    {
        // A pattern that doesn't compile makes preg_match() warn and return false; the warning isn't useful here.
        set_error_handler(static fn (): bool => true);
        try {
            return preg_match($this->toRegex($pattern), '') !== false;
        } finally {
            restore_error_handler();
        }
    }

    /**
     * Whether the value matches the admin pattern (a pattern that doesn't compile matches nothing).
     *
     * @param string $pattern
     * @param string $value
     * @return bool
     */
    public function matchesPattern(string $pattern, string $value): bool
    {
        if (!$this->isValidPattern($pattern)) {
            return false;
        }

        return preg_match($this->toRegex($pattern), $value) === 1;
    }
}
