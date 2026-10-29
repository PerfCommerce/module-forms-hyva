<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\ViewModel;

use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Framework\View\LayoutInterface;
use PerfCommerce\Forms\Block\Form as FormBlock;
use PerfCommerce\Modal\ViewModel\Modal as ModalViewModel;

/**
 * Forms in templates: `$viewModels->require(\PerfCommerce\Forms\ViewModel\Form::class)->render('contact')`.
 */
class Form implements ArgumentInterface
{
    /**
     * @param LayoutInterface $layout
     * @param ModalViewModel $modalViewModel
     */
    public function __construct(
        private readonly LayoutInterface $layout,
        private readonly ModalViewModel $modalViewModel
    ) {
    }

    /**
     * Render a form by identifier (store-aware) or numeric ID; '' when it isn't active in this store view.
     *
     * @param string|int $identifierOrId
     * @return string
     */
    public function render(string|int $identifierOrId): string
    {
        $key = is_int($identifierOrId) || ctype_digit($identifierOrId) ? 'form_id' : 'identifier';
        /** @var FormBlock $block */
        $block = $this->layout->createBlock(FormBlock::class, '', ['data' => [$key => (string) $identifierOrId]]);

        return $block->toHtml();
    }

    /**
     * Escaped attributes that make an element (preferably a <button>) open a form displayed as a modal.
     *
     * @param string $identifier
     * @return string
     */
    public function getTriggerAttributes(string $identifier): string
    {
        return $this->modalViewModel->getTriggerAttributes(
            FormBlock::MODAL_IDENTIFIER_PREFIX . strtolower(trim($identifier))
        );
    }
}
