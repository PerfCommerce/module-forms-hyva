<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Form;

use PerfCommerce\Forms\Model\Form;

/**
 * A form declared in code (di.xml, CodeFormPool; DECISIONS D14): same model and rules as a stored form, never saved, no
 * ID (so not block-cached; it is cached as part of the page) and no own cache tags.
 */
class CodeForm extends Form
{
    public const IDENTIFIER_PREFIX = 'code-';

    /**
     * Nothing stored to tag.
     *
     * @return string[]
     */
    public function getIdentities()
    {
        return [];
    }
}
