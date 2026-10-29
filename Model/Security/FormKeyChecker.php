<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Security;

use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Encryption\Helper\Security;

/**
 * Checks the form key sent in the JSON body against the session's.
 *
 * On FPC-cached Hyvä pages the key comes from hyva.getFormKey() (the form_key cookie), which core's
 * RegisterFormKeyFromCookie plugin copies into the session at the start of the request.
 */
class FormKeyChecker
{
    /**
     * @param FormKey $formKey
     */
    public function __construct(
        private readonly FormKey $formKey
    ) {
    }

    /**
     * Whether the posted key matches (constant-time comparison).
     *
     * @param mixed $postedKey
     * @return bool
     */
    public function isValid(mixed $postedKey): bool
    {
        return is_string($postedKey) && $postedKey !== ''
            && Security::compareStrings($postedKey, $this->formKey->getFormKey());
    }
}
