<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Controller\Form;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\NotFoundException;
use Magento\Framework\View\Result\Layout;
use PerfCommerce\Forms\Block\Form\ModalFragment;

/**
 * GET /pcforms/form/modal/identifier/<identifier>/ — cacheable fragment for ?pform= (404 when unknown or inactive).
 */
class Modal implements HttpGetActionInterface
{
    public const FRAGMENT_BLOCK = 'pcforms.modal.fragment';

    /**
     * @param RequestInterface $request
     * @param ResultFactory $resultFactory
     * @param HttpResponse $response
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly ResultFactory $resultFactory,
        private readonly HttpResponse $response
    ) {
    }

    /**
     * Render the fragment.
     *
     * @return Layout
     * @throws NotFoundException
     */
    public function execute(): Layout
    {
        /** @var Layout $result */
        $result = $this->resultFactory->create(ResultFactory::TYPE_LAYOUT);
        $block = $result->getLayout()->getBlock(self::FRAGMENT_BLOCK);
        $identifier = strtolower(trim((string) $this->request->getParam('identifier')));
        if (!$block instanceof ModalFragment || !preg_match('/^[a-z][a-z0-9_-]{0,127}$/', $identifier)) {
            throw new NotFoundException(__('Page not found.'));
        }
        $block->setData('identifier', $identifier);
        if ($block->getFormBlock()->getForm() === null) {
            throw new NotFoundException(__('Page not found.'));
        }
        $this->response->setHeader('X-Robots-Tag', 'noindex, nofollow', true);

        return $result;
    }
}
