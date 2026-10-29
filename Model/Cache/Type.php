<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Cache;

use PerfCommerce\Base\Model\Cache\AbstractCacheType;

/**
 * "PerfCommerce Forms" in System → Cache Management: rendered form HTML (CLAUDE.md §6).
 */
class Type extends AbstractCacheType
{
    public const TYPE_IDENTIFIER = 'perfcommerce_forms';
    public const CACHE_TAG = 'PERFCOMMERCE_FORMS';
}
