<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Api\Data;

use PerfCommerce\Modal\Api\Data\LabeledEnumInterface;

enum FieldWidth: string implements LabeledEnumInterface
{
    case Full = 'full';
    case Half = 'half';

    /**
     * @inheritDoc
     */
    public function label(): string
    {
        return match ($this) {
            self::Full => 'Full width',
            self::Half => 'Half width (side by side from tablet size)',
        };
    }
}
