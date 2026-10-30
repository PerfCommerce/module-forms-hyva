<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Integration\PageBuilder;

use Magento\Cms\Model\Template\FilterProvider;
use Magento\PageBuilder\Model\Config as PageBuilderConfig;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PerfCommerce\Forms\Model\Form\RenderRegistry;
use PerfCommerce\Forms\Model\PageBuilder\FormOptionsProvider;
use PerfCommerce\Forms\Test\Integration\FormTestData;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The Page Builder content type "PerfCommerce Form": registered config, stage preview data, and its stored master
 * format (the widget directive inside the element's div) rendering the form on the storefront.
 */
#[CoversClass(FormOptionsProvider::class)]
#[DbIsolation(true)]
class ContentTypeTest extends TestCase
{
    #[Test]
    #[AppArea('adminhtml')]
    public function theContentTypeIsRegisteredWithItsFormAndPreviewData(): void
    {
        $types = Bootstrap::getObjectManager()->get(PageBuilderConfig::class)->getContentTypes();

        self::assertArrayHasKey('pc_form', $types);
        $type = $types['pc_form'];
        self::assertSame('pagebuilder_pc_form_form', $type['form']);
        self::assertSame('add_content', $type['menu_section']);
        // Raw config: the provider is resolved by Page Builder's additional data parser when the stage loads.
        self::assertSame(
            FormOptionsProvider::class,
            $type['additional_data']['formConfig']['item']['options']['value']
        );
    }

    #[Test]
    #[AppArea('adminhtml')]
    public function previewOptionsListFormsWithFieldCountDeliveryAndDisplay(): void
    {
        $inline = FormTestData::create('pb-inline', ['title' => 'PB inline']);
        $modal = FormTestData::create('pb-modal', [
            'title' => 'PB modal',
            'display_as_modal' => 1,
            'is_active' => 0,
            'delivery_method' => 'hubspot',
            'hubspot_form_guid' => '1a2b3c4d-1234-5678-9abc-0123456789ab',
        ]);

        $options = Bootstrap::getObjectManager()->get(FormOptionsProvider::class)->getData('options')['options'];
        $byId = array_column($options, null, 'value');

        self::assertSame('PB inline (pb-inline)', $byId[(string) $inline->getFormId()]['label']);
        self::assertSame('4 field(s), Email, inline', $byId[(string) $inline->getFormId()]['detail']);
        self::assertSame('4 field(s), HubSpot, modal (disabled)', $byId[(string) $modal->getFormId()]['detail']);
    }

    #[Test]
    #[AppArea('frontend')]
    public function theStoredMasterFormatRendersTheForm(): void
    {
        /** @var \Magento\TestFramework\ObjectManager $objectManager */
        $objectManager = Bootstrap::getObjectManager();
        $objectManager->removeSharedInstance(RenderRegistry::class);
        $form = FormTestData::create('pb-render');
        // What the stage saves (master template + converter output).
        $content = sprintf(
            '<div data-content-type="pc_form" data-appearance="default" data-element="main">'
            . '{{widget type="PerfCommerce\\Forms\\Block\\Widget\\Form" form_id="%d"}}</div>',
            $form->getFormId()
        );

        $html = $objectManager->get(FilterProvider::class)->getPageFilter()->filter($content);

        self::assertStringContainsString('data-content-type="pc_form"', $html);
        self::assertStringContainsString('data-pc-form="pb-render"', $html);
    }
}
