<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Unit\Model\Delivery\HubSpot;

use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Api\Data\SubmissionInterface;
use PerfCommerce\Forms\Model\Config;
use PerfCommerce\Forms\Model\Delivery\HubSpot\Client;
use PerfCommerce\Forms\Model\Delivery\HubSpot\ClientResponse;
use PerfCommerce\Forms\Model\Delivery\HubSpot\HubSpotDelivery;
use PerfCommerce\Forms\Model\Delivery\HubSpot\PayloadBuilder;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(HubSpotDelivery::class)]
class HubSpotDeliveryTest extends TestCase
{
    private const GUID = '1a2b3c4d-1234-5678-9abc-0123456789ab';

    #[Test]
    public function postsToThePortalAndFormOfTheSubmission(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::once())->method('submit')
            ->with('123456', self::GUID, ['fields' => []])
            ->willReturn(new ClientResponse(200, '{"inlineMessage":"Thanks"}'));

        $result = $this->delivery($client)->deliver($this->submission(), $this->form());

        self::assertTrue($result->success);
        self::assertSame('Accepted by HubSpot (HTTP 200).', $result->message);
    }

    /**
     * @return array<string, array{ClientResponse, bool, string}>
     */
    public static function failures(): array
    {
        return [
            'validation error' => [new ClientResponse(400, '{"status":"error","errors":[{"message":"Error in '
                . '\'fields.email\'. Invalid email address","errorType":"INVALID_EMAIL"}]}'), false,
                "HubSpot answered HTTP 400: Error in 'fields.email'. Invalid email address"],
            'unknown form' => [new ClientResponse(404, '{"status":"error","message":"Form not found"}'), false,
                'HTTP 404: Form not found'],
            'rate limited' => [new ClientResponse(429, ''), true, 'HTTP 429'],
            'server error' => [new ClientResponse(503, '<html>Service Unavailable</html>'), true,
                'HTTP 503: Service Unavailable'],
            'timeout' => [new ClientResponse(0, '', 'Operation timed out'), true,
                'HubSpot could not be reached: Operation timed out'],
        ];
    }

    #[Test]
    #[DataProvider('failures')]
    public function failuresAreRetryableOnlyForRateLimitsServerAndNetworkErrors(
        ClientResponse $response,
        bool $retryable,
        string $message
    ): void {
        $client = $this->createConfiguredStub(Client::class, ['submit' => $response]);

        $result = $this->delivery($client)->deliver($this->submission(), $this->form());

        self::assertFalse($result->success);
        self::assertSame($retryable, $result->retryable);
        self::assertStringContainsString($message, $result->message);
    }

    #[Test]
    public function missingPortalOrGuidFailsWithoutCallingHubSpot(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::never())->method('submit');

        $noPortal = $this->delivery($client, '')->deliver($this->submission(), $this->form());
        $noGuid = $this->delivery($client)->deliver($this->submission(), $this->form(null));

        self::assertSame('The HubSpot portal ID is not configured for this website.', $noPortal->message);
        self::assertSame('The form has no HubSpot form GUID.', $noGuid->message);
        self::assertFalse($noPortal->retryable);
    }

    /**
     * @param Client $client
     * @param string $portalId
     * @return HubSpotDelivery
     */
    private function delivery(Client $client, string $portalId = '123456'): HubSpotDelivery
    {
        return new HubSpotDelivery(
            $this->createConfiguredStub(Config::class, ['getHubspotPortalId' => $portalId]),
            $this->createConfiguredStub(PayloadBuilder::class, ['build' => ['fields' => []]]),
            $client
        );
    }

    /**
     * @return SubmissionInterface
     */
    private function submission(): SubmissionInterface
    {
        return $this->createConfiguredStub(SubmissionInterface::class, ['getStoreId' => 1]);
    }

    /**
     * @param string|null $guid
     * @return FormInterface
     */
    private function form(?string $guid = self::GUID): FormInterface
    {
        return $this->createConfiguredStub(FormInterface::class, ['getHubspotFormGuid' => $guid]);
    }
}
