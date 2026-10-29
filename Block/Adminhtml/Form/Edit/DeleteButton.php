<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Block\Adminhtml\Form\Edit;

use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;

class DeleteButton extends GenericButton implements ButtonProviderInterface
{
    /**
     * Shown for existing forms only; deletes with a POST after confirmation.
     *
     * @return array<string, mixed>
     */
    public function getButtonData()
    {
        if (!$this->getFormId()) {
            return [];
        }

        return [
            'label' => __('Delete Form'),
            'class' => 'delete',
            'on_click' => sprintf(
                "deleteConfirm('%s', '%s', {data: {}})",
                __('Are you sure you want to delete this form? Its submissions are kept.'),
                $this->getUrl('*/*/delete', ['form_id' => $this->getFormId()])
            ),
            'sort_order' => 20,
        ];
    }
}
