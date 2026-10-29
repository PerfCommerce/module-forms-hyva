<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Submission;

/**
 * Normalises a submitted text value (DECISIONS D3): valid UTF-8, CRLF → LF, control characters removed (line breaks
 * kept only for multi-line values), trimmed. HTML is kept as typed; every output escapes it.
 */
class ValueSanitizer
{
    /**
     * Clean value, or null when the input isn't valid UTF-8 text.
     *
     * @param mixed $value Scalar from the JSON body
     * @param bool $multiline
     * @return string|null
     */
    public function clean(mixed $value, bool $multiline = false): ?string
    {
        if ($value === null || $value === false) {
            return '';
        }
        if (is_bool($value)) {
            return '1';
        }
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            return null;
        }
        $value = (string) $value;
        if (!mb_check_encoding($value, 'UTF-8')) {
            return null;
        }
        $value = str_replace(["\r\n", "\r"], "\n", $value);
        $value = (string) preg_replace(
            $multiline ? '/[\x00-\x09\x0B-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u',
            $multiline ? '' : ' ',
            $value
        );
        if ($multiline) {
            $value = (string) preg_replace("/\n{3,}/", "\n\n", $value);
        }

        return trim($value);
    }
}
