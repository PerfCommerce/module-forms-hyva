<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Security;

/**
 * A text field people don't see (moved off screen, hidden from assistive technology, not focusable) but simple bots
 * fill in. A filled honeypot gets a fake success and nothing is stored (DECISIONS D6).
 */
class Honeypot
{
    public const FIELD = 'pc_website';

    /**
     * Whether the request body filled the honeypot.
     *
     * @param array<string,mixed> $body
     * @return bool
     */
    public function isTriggered(array $body): bool
    {
        $value = $body[self::FIELD] ?? '';

        return !is_string($value) || trim($value) !== '';
    }
}
