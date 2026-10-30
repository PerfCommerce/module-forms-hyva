<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Integration\Controller\Adminhtml\Submission;

use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\View\Element\UiComponent\DataProvider\CollectionFactory;
use Magento\TestFramework\TestCase\AbstractBackendController;
use PerfCommerce\Forms\Model\ResourceModel\Submission\Grid\Collection;
use PerfCommerce\Forms\Test\Integration\FormTestData;
use PerfCommerce\Forms\Test\Integration\SubmissionTestData;

/**
 * The submissions grid (ACL tests inherited) and its collection's plain-text values for the CSV export.
 *
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
class IndexTest extends AbstractBackendController
{
    /**
     * @var string
     */
    protected $resource = 'PerfCommerce_Forms::submissions';

    /**
     * @var string
     */
    protected $uri = 'backend/perfcommerce_forms/submission/index';

    public function testGridRenders(): void
    {
        $this->dispatch($this->uri);

        /** @var HttpResponse $response */
        $response = $this->getResponse();
        self::assertStringContainsString('perfcommerce_forms_submission_listing', (string) $response->getBody());
    }

    public function testGridCollectionAddsThePayloadAsTextNewestFirst(): void
    {
        $form = FormTestData::create('contact');
        $old = SubmissionTestData::create($form, ['created_at' => '2026-01-01 10:00:00']);
        $new = SubmissionTestData::create($form, ['created_at' => '2026-02-01 10:00:00']);

        /** @var Collection $collection */
        $collection = $this->_objectManager->create(CollectionFactory::class)
            ->getReport('perfcommerce_forms_submission_listing_data_source');
        $collection->addFieldToFilter('form_identifier', 'contact');
        $items = array_values($collection->getItems());

        self::assertSame([(int) $new->getSubmissionId(), (int) $old->getSubmissionId()], array_map(
            static fn ($item): int => (int) $item->getData('submission_id'),
            $items
        ));
        self::assertSame(
            "Name: Jane <script>x</script>\nEmail: jane@example.com\nTopic: support\nMessage: Hello there",
            $items[0]->getData(Collection::PAYLOAD_TEXT)
        );
    }
}
