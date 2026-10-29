<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Form;

/**
 * Recipient lists of a form are stored as text: addresses separated by commas, semicolons or new lines.
 */
class EmailList
{
    /**
     * Trimmed, de-duplicated addresses in order.
     *
     * @param string|null $list
     * @return string[]
     */
    public function parse(?string $list): array
    {
        if ($list === null) {
            return [];
        }
        $emails = preg_split('/[\s,;]+/', $list) ?: [];

        return array_values(array_unique(array_filter($emails, static fn (string $email): bool => $email !== '')));
    }
}
