<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Integration\Block;

use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Helper\Bootstrap;
use PerfCommerce\Forms\Block\PformLoader;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The ?pform= loader block (its placement on CMS pages and the home page is checked in the storefront).
 */
#[CoversClass(PformLoader::class)]
#[AppArea('frontend')]
class PformLoaderTest extends TestCase
{
    #[Test]
    public function rendersTheLoaderWithTheStoreEndpointAndTheGenericTag(): void
    {
        $block = $this->block();
        $html = $block->toHtml();

        self::assertStringContainsString("get('pform')", $html);
        // escapeJs() writes "/" as \u002F.
        self::assertStringContainsString('pcforms/form/modal/', str_replace('\\u002F', '/', $html));
        self::assertSame(['perfcommerce_form'], $block->getIdentities());
    }

    #[Test]
    #[Config('perfcommerce_forms/general/url_param', '0', 'store', 'default')]
    public function rendersNothingWhenSwitchedOff(): void
    {
        self::assertSame('', $this->block()->toHtml());
    }

    /**
     * @return PformLoader
     */
    private function block(): PformLoader
    {
        /** @var PformLoader $block */
        $block = Bootstrap::getObjectManager()->get(LayoutInterface::class)->createBlock(PformLoader::class);

        return $block;
    }
}
