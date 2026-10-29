<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Api\Data;

use PerfCommerce\Modal\Api\Data\LabeledEnumInterface;

enum ReplyToMode: string implements LabeledEnumInterface
{
    case None = 'none';
    case Fixed = 'static';
    case Field = 'field';

    /**
     * @inheritDoc
     */
    public function label(): string
    {
        return match ($this) {
            self::None => 'No reply-to',
            self::Fixed => 'Fixed address',
            self::Field => 'The submitter\'s email field',
        };
    }
}
