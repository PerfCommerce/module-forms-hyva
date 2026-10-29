<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Api\Data;

use PerfCommerce\Modal\Api\Data\LabeledEnumInterface;

enum DeliveryMethod: string implements LabeledEnumInterface
{
    case Email = 'email';
    case HubSpot = 'hubspot';

    /**
     * @inheritDoc
     */
    public function label(): string
    {
        return match ($this) {
            self::Email => 'Email',
            self::HubSpot => 'HubSpot',
        };
    }
}
