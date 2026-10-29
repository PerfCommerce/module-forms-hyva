<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Api\Data;

use PerfCommerce\Modal\Api\Data\LabeledEnumInterface;

enum SubmissionStatus: string implements LabeledEnumInterface
{
    case Pending = 'pending';
    case Delivered = 'delivered';
    case Failed = 'failed';

    /**
     * @inheritDoc
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Delivered => 'Delivered',
            self::Failed => 'Failed',
        };
    }
}
