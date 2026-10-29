<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Integration\Model\Delivery;

use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PerfCommerce\Forms\Api\SubmissionRepositoryInterface;
use PerfCommerce\Forms\Model\Delivery\DeliveryPool;
use PerfCommerce\Forms\Model\Delivery\Dispatcher;
use PerfCommerce\Forms\Model\Delivery\HubSpot\Client;
use PerfCommerce\Forms\Model\Delivery\HubSpot\ClientResponse;
use PerfCommerce\Forms\Model\Delivery\HubSpot\HubSpotDelivery;
use PerfCommerce\Forms\Model\Delivery\Processor;
use PerfCommerce\Forms\Model\Submission\RequestContext;
use PerfCommerce\Forms\Model\Submission\SubmitService;
use PerfCommerce\Forms\Test\Integration\FormTestData;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * HubSpot delivery through the whole pipeline with the HTTP client replaced (no real HubSpot call).
 *
 * The settings are website-scoped; the config fixture sets them for the store view, because store-scope reads don't
 * inherit website values set in the test's mutable config (they do from the database).
 */
#[CoversClass(HubSpotDelivery::class)]
#[AppArea('frontend')]
#[DbIsolation(true)]
class HubSpotDeliveryTest extends TestCase
{
    private const GUID = '1a2b3c4d-1234-5678-9abc-0123456789ab';

    /**
     * @var ObjectManager
     */
    private $objectManager;

    /**
     * Requests the stubbed client received: [portalId, formGuid, payload].
     *
     * @var array<int, array{0: string, 1: string, 2: array<string,mixed>}>
     */
    private array $requests = [];

    protected function setUp(): void
    {
        /** @var ObjectManager $objectManager */
        $objectManager = Bootstrap::getObjectManager();
        $this->objectManager = $objectManager;
        $shared = [
            HubSpotDelivery::class, DeliveryPool::class, Processor::class, Dispatcher::class, SubmitService::class,
        ];
        foreach ($shared as $class) {
            $this->objectManager->removeSharedInstance($class);
        }
    }

    protected function tearDown(): void
    {
        $this->objectManager->removeSharedInstance(Client::class);
    }

    #[Test]
    #[Config('perfcommerce_forms/delivery/async', 0)]
    #[Config('perfcommerce_forms/hubspot/portal_id', '123456', 'store', 'default')]
    #[Config('perfcommerce_forms/hubspot/newsletter_property', 'newsletter_opt_in', 'store', 'default')]
    public function aHubspotFormIsDeliveredServerSideWithContextAndConsent(): void
    {
        $this->stubClient(new ClientResponse(200, '{"inlineMessage":"Thanks!"}'));
        FormTestData::create('lead', [
            'delivery_method' => 'hubspot',
            'hubspot_form_guid' => self::GUID,
            'email_to' => null,
            'show_newsletter' => 1,
        ]);

        $submissionId = $this->submit('lead', ['hutk' => str_repeat('cd', 16), 'newsletter' => true]);

        self::assertCount(1, $this->requests);
        [$portalId, $guid, $payload] = $this->requests[0];
        self::assertSame(['123456', self::GUID], [$portalId, $guid]);
        self::assertContains(
            ['objectTypeId' => '0-1', 'name' => 'email', 'value' => 'jane@example.com'],
            $payload['fields']
        );
        self::assertContains(
            ['objectTypeId' => '0-1', 'name' => 'newsletter_opt_in', 'value' => 'true'],
            $payload['fields']
        );
        self::assertSame(str_repeat('cd', 16), $payload['context']['hutk']);
        self::assertTrue($payload['legalConsentOptions']['consent']['consentToProcess']);
        self::assertStringContainsString('privacy policy', $payload['legalConsentOptions']['consent']['text']);
        $submission = $this->objectManager->get(SubmissionRepositoryInterface::class)->getById($submissionId);
        self::assertSame('delivered', $submission->getStatus());
        self::assertSame('hubspot', $submission->getDeliveryMethod());
    }

    #[Test]
    #[Config('perfcommerce_forms/delivery/async', 0)]
    #[Config('perfcommerce_forms/hubspot/portal_id', '123456', 'store', 'default')]
    public function aRejectedSubmissionIsMarkedFailedWithHubspotsMessage(): void
    {
        $this->stubClient(new ClientResponse(400, '{"errors":[{"message":"Invalid email address"}]}'));
        FormTestData::create('lead', ['delivery_method' => 'hubspot', 'hubspot_form_guid' => self::GUID]);

        $submission = $this->objectManager->get(SubmissionRepositoryInterface::class)->getById($this->submit('lead'));

        self::assertSame('failed', $submission->getStatus());
        self::assertSame(
            'HubSpot answered HTTP 400: Invalid email address',
            $submission->getDeliveryLog()[0]['message']
        );
    }

    /**
     * Replace the HTTP client.
     *
     * @param ClientResponse $response
     * @return void
     */
    private function stubClient(ClientResponse $response): void
    {
        $client = $this->createStub(Client::class);
        $client->method('submit')->willReturnCallback(
            function (string $portalId, string $guid, array $payload) use ($response): ClientResponse {
                $this->requests[] = [$portalId, $guid, $payload];
                return $response;
            }
        );
        $this->objectManager->addSharedInstance($client, Client::class);
    }

    /**
     * Submit valid values through the service; returns the submission ID.
     *
     * @param string $identifier
     * @param array<string,mixed> $extra
     * @return int
     */
    private function submit(string $identifier, array $extra = []): int
    {
        $result = $this->objectManager->get(SubmitService::class)->submit(
            $extra + [
                'form' => $identifier,
                'consent' => true,
                'values' => ['name' => 'Jane', 'email' => 'jane@example.com', 'message' => 'Hi'],
            ],
            new RequestContext(
                1,
                null,
                '10.8.' . random_int(0, 255) . '.' . random_int(1, 254),
                'USD',
                'https://example.com/lead',
                'Lead',
                isset($extra['hutk']) ? (string) $extra['hutk'] : null
            )
        );
        self::assertTrue($result->isSuccess());

        return (int) $result->submissionId;
    }
}
