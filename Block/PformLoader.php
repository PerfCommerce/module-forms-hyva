<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Block;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use PerfCommerce\Forms\Model\Config;
use PerfCommerce\Forms\Model\Form as FormModel;

/**
 * The tiny "?pform=<identifier>" loader on CMS pages (DECISIONS D10). The page HTML is the same with or without the
 * parameter; the script only acts when it is in the URL. Carries the generic form tag, so saving the Forms
 * configuration (which can switch the loader off) purges the CMS pages too.
 */
class PformLoader extends Template implements IdentityInterface
{
    /**
     * @var string
     */
    protected $_template = 'PerfCommerce_Forms::js/pform-loader.phtml';

    /**
     * @param Context $context
     * @param Config $config
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        private readonly Config $config,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Nothing when opening forms from the URL is switched off.
     *
     * @return string
     */
    protected function _toHtml()
    {
        $storeId = (int) $this->_storeManager->getStore()->getId();

        return $this->config->isUrlParamEnabled($storeId) ? parent::_toHtml() : '';
    }

    /**
     * Fragment endpoint of the store view, without the identifier.
     *
     * @return string
     */
    public function getEndpointUrl(): string
    {
        return $this->getUrl('pcforms/form/modal', ['_nosid' => true]);
    }

    /**
     * @inheritDoc
     */
    public function getIdentities()
    {
        return [FormModel::CACHE_TAG];
    }
}
