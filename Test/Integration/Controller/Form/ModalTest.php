<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Integration\Controller\Form;

use Magento\Framework\App\Cache\StateInterface as CacheState;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\TestFramework\TestCase\AbstractController;
use PerfCommerce\Forms\Block\Form\ModalFragment;
use PerfCommerce\Forms\Controller\Form\Modal;
use PerfCommerce\Forms\Model\Form\RenderRegistry;
use PerfCommerce\Forms\Test\Integration\FormTestData;
use PerfCommerce\Modal\Model\Modal\RenderRegistry as ModalRenderRegistry;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * The ?pform= fragment endpoint: the form in a PerfCommerce modal plus its page scripts, cacheable and tagged.
 *
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 */
#[CoversClass(Modal::class)]
#[CoversClass(ModalFragment::class)]
class ModalTest extends AbstractController
{
    /**
     * @var bool
     */
    private bool $fullPageCacheWasEnabled = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->_objectManager->removeSharedInstance(RenderRegistry::class);
        $this->_objectManager->removeSharedInstance(ModalRenderRegistry::class);
        // A Hyvä theme, as on the storefront: only then Hyvä injects $hyvaCsp (its modal script uses it).
        $this->_objectManager->get(\Magento\Framework\View\DesignInterface::class)
            ->setDesignTheme('Hyva/default', 'frontend');
        $this->fullPageCacheWasEnabled = $this->_objectManager->get(CacheState::class)->isEnabled('full_page');
        $this->_objectManager->get(TypeListInterface::class)->cleanType('full_page');
    }

    protected function tearDown(): void
    {
        $this->_objectManager->get(CacheState::class)->setEnabled('full_page', $this->fullPageCacheWasEnabled);
        $this->_objectManager->get(TypeListInterface::class)->cleanType('full_page');
        parent::tearDown();
    }

    public function testReturnsTheModalWithItsScriptsAndCacheHeaders(): void
    {
        $form = FormTestData::create('contact', ['modal_trigger_label' => 'Open']);
        // LayoutPlugin only sets the public cache headers and X-Magento-Tags with the full page cache enabled.
        $this->_objectManager->get(CacheState::class)->setEnabled('full_page', true);

        $this->dispatch('pcforms/form/modal/identifier/contact');

        /** @var HttpResponse $response */
        $response = $this->getResponse();
        $body = (string) $response->getBody();
        self::assertSame(200, $response->getHttpResponseCode());
        self::assertStringContainsString('data-dialog-ref-name="pc-modal-code-pcform-contact"', $body);
        self::assertStringContainsString('data-pc-form="contact"', $body);
        self::assertStringNotContainsString('data-pc-modal="code-pcform-contact"', $body, 'no trigger button');
        foreach (['hyva.modal', 'pcModal', 'pcForms'] as $global) {
            self::assertMatchesRegularExpression(
                '#<template data-pc-forms-dep data-global="' . preg_quote($global, '#') . '">\s*<script>#',
                $body
            );
        }
        self::assertStringContainsString('public', $this->header($response, 'X-Magento-Cache-Control'));
        self::assertSame('noindex, nofollow', $this->header($response, 'X-Robots-Tag'));
        $tags = explode(',', $this->header($response, 'X-Magento-Tags'));
        $expected = ['perfcommerce_form_' . $form->getFormId(), 'perfcommerce_form_contact', 'perfcommerce_form'];
        foreach ($expected as $tag) {
            self::assertContains($tag, $tags);
        }
    }

    public function testUnknownOrInactiveFormsAndBadIdentifiersAreNotFound(): void
    {
        FormTestData::create('off', ['is_active' => 0]);

        foreach (['nope', 'off', '1abc'] as $identifier) {
            $this->dispatch('pcforms/form/modal/identifier/' . $identifier);
            /** @var HttpResponse $response */
            $response = $this->getResponse();
            /** @var HttpRequest $request */
            $request = $this->getRequest();
            self::assertSame(404, $response->getHttpResponseCode(), $identifier);
            self::assertSame('noroute', $request->getControllerName());
            $this->resetRequest();
            $this->_objectManager->removeSharedInstance(\Magento\Framework\App\ResponseInterface::class);
            $this->_response = $this->_objectManager->get(\Magento\Framework\App\ResponseInterface::class);
        }
    }

    /**
     * A response header's value ('' when missing).
     *
     * @param HttpResponse $response
     * @param string $name
     * @return string
     */
    private function header(HttpResponse $response, string $name): string
    {
        $header = $response->getHeader($name);

        return $header instanceof \Laminas\Http\Header\HeaderInterface ? $header->getFieldValue() : '';
    }
}
