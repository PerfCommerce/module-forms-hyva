<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Ui\DataProvider\Form\Modifier;

use Magento\Ui\DataProvider\Modifier\ModifierInterface;
use PerfCommerce\Forms\Api\Data\FieldType;

/**
 * Field type labels and the types with options, for the field rows' headers and the options grid's visibility.
 */
class Fields implements ModifierInterface
{
    /**
     * Data unchanged.
     *
     * @param array<int|string,mixed> $data
     * @return array<int|string,mixed>
     */
    public function modifyData(array $data)
    {
        return $data;
    }

    /**
     * Add typeLabels and optionTypes to the field rows' config.
     *
     * @param array<string,mixed> $meta
     * @return array<string,mixed>
     */
    public function modifyMeta(array $meta)
    {
        $typeLabels = [];
        $optionTypes = [];
        foreach (FieldType::cases() as $type) {
            $typeLabels[$type->value] = (string) __($type->label());
            if ($type->hasOptions()) {
                $optionTypes[] = $type->value;
            }
        }
        $config = &$meta['fields_fieldset']['children']['fields']['arguments']['data']['config'];
        $config['typeLabels'] = $typeLabels;
        $config['optionTypes'] = $optionTypes;
        unset($config);

        return $meta;
    }
}
