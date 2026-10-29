<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Block\Adminhtml\Form\Edit;

use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;
use Magento\Ui\Component\Control\Container;

/**
 * "Save" (stay on the form) with a "Save & Close" option.
 */
class SaveButton extends GenericButton implements ButtonProviderInterface
{
    private const FORM = 'perfcommerce_forms_form_form.perfcommerce_forms_form_form';

    /**
     * Get the button data.
     *
     * @return array<string, mixed>
     */
    public function getButtonData()
    {
        return [
            'label' => __('Save'),
            'class' => 'save primary',
            'data_attribute' => $this->saveAction('continue'),
            'class_name' => Container::SPLIT_BUTTON,
            'options' => [
                [
                    'id_hard' => 'save_and_close',
                    'label' => __('Save & Close'),
                    'data_attribute' => $this->saveAction('close'),
                ],
            ],
            'dropdown_button_aria_label' => __('Save options'),
            'sort_order' => 90,
        ];
    }

    /**
     * Save action.
     *
     * @param string $back
     * @return array<string, mixed>
     */
    private function saveAction(string $back): array
    {
        return [
            'mage-init' => [
                'buttonAdapter' => [
                    'actions' => [
                        ['targetName' => self::FORM, 'actionName' => 'save', 'params' => [true, ['back' => $back]]],
                    ],
                ],
            ],
        ];
    }
}
