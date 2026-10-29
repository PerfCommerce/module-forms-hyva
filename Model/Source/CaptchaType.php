<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * "Enable for PerfCommerce Forms" in the storefront reCAPTCHA settings: only v3 (invisible) is supported, because the
 * forms submit with fetch() and get a token right before sending.
 */
class CaptchaType implements OptionSourceInterface
{
    public const RECAPTCHA_V3 = 'recaptcha_v3';

    /**
     * Options for a select.
     *
     * @return array<int, array{value: string, label: \Magento\Framework\Phrase}>
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => '', 'label' => __('No')],
            ['value' => self::RECAPTCHA_V3, 'label' => __('reCAPTCHA v3 Invisible')],
        ];
    }
}
