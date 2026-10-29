<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Api\Data;

use PerfCommerce\Modal\Api\Data\LabeledEnumInterface;

/**
 * Extra format check for plain text fields (email and phone fields always check their own format).
 */
enum TextFormat: string implements LabeledEnumInterface
{
    case None = '';
    case Email = 'email';
    case Phone = 'phone';

    /**
     * @inheritDoc
     */
    public function label(): string
    {
        return match ($this) {
            self::None => 'None',
            self::Email => 'Email address',
            self::Phone => 'Phone number',
        };
    }
}
