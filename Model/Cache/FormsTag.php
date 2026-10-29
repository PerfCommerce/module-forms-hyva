<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Cache;

use Magento\Framework\DataObject\IdentityInterface;
use PerfCommerce\Forms\Model\Form;

/**
 * The tag every rendered form carries (DECISIONS D12): cleaning it purges all cached forms and the pages that show
 * them, e.g. after the consent text or the reCAPTCHA settings change.
 */
class FormsTag implements IdentityInterface
{
    /**
     * @inheritDoc
     */
    public function getIdentities()
    {
        return [Form::CACHE_TAG];
    }
}
