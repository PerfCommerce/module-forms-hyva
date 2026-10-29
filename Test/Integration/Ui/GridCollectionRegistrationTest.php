<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Integration\Ui;

use Magento\Framework\View\Element\UiComponent\DataProvider\CollectionFactory;
use Magento\TestFramework\Helper\Bootstrap;
use PerfCommerce\Forms\Model\ResourceModel\Form\Grid\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The form grid collection is registered without unregistering other modules' grids in the admin.
 *
 * Regression: an area-scoped (etc/adminhtml/di.xml) "collections" argument replaced the global one, so e.g. the
 * CMS page grid failed with "Not registered handle cms_page_listing_data_source".
 *
 * @magentoAppArea adminhtml
 */
class GridCollectionRegistrationTest extends TestCase
{
    /**
     * @return array<string, array{0: string}>
     */
    public static function coreDataSources(): array
    {
        return [
            'cms pages' => ['cms_page_listing_data_source'],
            'cms blocks' => ['cms_block_listing_data_source'],
            'customers' => ['customer_listing_data_source'],
            'orders' => ['sales_order_grid_data_source'],
        ];
    }

    #[Test]
    public function registersTheFormGridCollection(): void
    {
        $factory = Bootstrap::getObjectManager()->create(CollectionFactory::class);

        self::assertInstanceOf(Collection::class, $factory->getReport('perfcommerce_forms_form_listing_data_source'));
    }

    #[Test]
    #[DataProvider('coreDataSources')]
    public function keepsOtherGridCollectionsRegistered(string $dataSource): void
    {
        $factory = Bootstrap::getObjectManager()->create(CollectionFactory::class);

        self::assertIsObject($factory->getReport($dataSource));
    }
}
