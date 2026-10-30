<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Block\Form;

use Hyva\Theme\Model\PageJsDependencyRegistry;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use PerfCommerce\Forms\Block\Form as FormBlock;

/**
 * Response of GET /pcforms/form/modal/identifier/<id>/ (DECISIONS D10): the form in a PerfCommerce modal, plus the page
 * scripts it needs, each in a <template data-global="…"> so the loader runs only the missing ones.
 */
class ModalFragment extends Template
{
    /**
     * @var string
     */
    protected $_template = 'PerfCommerce_Forms::form/modal-fragment.phtml';

    /**
     * @var FormBlock|null
     */
    private ?FormBlock $formBlock = null;

    /**
     * @param Context $context
     * @param PageJsDependencyRegistry $jsRegistry
     * @param array<string,string> $globals Dependency template => global it defines
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        private readonly PageJsDependencyRegistry $jsRegistry,
        private readonly array $globals = [],
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * The form block (inline_only: the fragment wraps it in a modal itself).
     *
     * @return FormBlock
     */
    public function getFormBlock(): FormBlock
    {
        if ($this->formBlock === null) {
            /** @var FormBlock $block */
            $block = $this->getLayout()->createBlock(FormBlock::class, '', ['data' => [
                'identifier' => (string) $this->getData('identifier'),
                'inline_only' => true,
            ]]);
            $this->formBlock = $block;
        }

        return $this->formBlock;
    }

    /**
     * The modal with the form (no trigger button), or '' when the form isn't available.
     *
     * @return string
     */
    public function getModalHtml(): string
    {
        $formBlock = $this->getFormBlock();
        $form = $formBlock->getForm();
        $html = $form === null ? '' : $formBlock->toHtml();

        return $html === '' || $form === null ? '' : $formBlock->createModalBlock($form, $html, false)->toHtml();
    }

    /**
     * Page scripts of the rendered blocks, as [global, html] pairs (by priority).
     *
     * Read from the blocks' declared dependencies (BlockJsDependencies data) and from Hyvä's registry, so the fragment
     * doesn't depend on the registry's observer having run.
     *
     * @return array<int, array{0: string, 1: string}>
     */
    public function getDependencies(): array
    {
        $priorities = [];
        foreach ($this->jsRegistry->getUnsortedJsDependencies() as $dependency) {
            if (isset($dependency['template'])) {
                $priorities[$dependency['template']] = (int) $dependency['priority'];
            }
        }
        foreach ($this->getLayout()->getAllBlocks() as $block) {
            foreach ((array) $block->getData('hyva_js_template_dependencies') as $template => $priority) {
                $priorities[(string) $template] ??= (int) ($priority ?? 10);
            }
        }
        asort($priorities);
        $result = [];
        foreach (array_keys($priorities) as $template) {
            /** @var Template $renderer */
            $renderer = $this->getLayout()->createBlock(Template::class);
            $renderer->setTemplate($template);
            $result[] = [$this->globals[$template] ?? '', $renderer->toHtml()];
        }

        return $result;
    }
}
