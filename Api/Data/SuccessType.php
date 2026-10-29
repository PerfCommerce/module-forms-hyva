<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Api\Data;

use PerfCommerce\Modal\Api\Data\LabeledEnumInterface;

enum SuccessType: string implements LabeledEnumInterface
{
    case Message = 'message';
    case Redirect = 'redirect';

    /**
     * @inheritDoc
     */
    public function label(): string
    {
        return match ($this) {
            self::Message => 'Show a message',
            self::Redirect => 'Redirect to a URL',
        };
    }
}
