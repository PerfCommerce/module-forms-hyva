<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Unit\Model\Delivery\HubSpot;

use PerfCommerce\Forms\Api\Data\SubmissionInterface;
use PerfCommerce\Forms\Model\Config;
use PerfCommerce\Forms\Model\Delivery\HubSpot\PayloadBuilder;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(PayloadBuilder::class)]
class PayloadBuilderTest extends TestCase
{
    #[Test]
    public function buildsContactFieldsContextConsentAndNewsletter(): void
    {
        $body = $this->builder('newsletter_opt_in', 42)->build($this->submission(true));

        self::assertSame([
            ['objectTypeId' => '0-1', 'name' => 'firstname', 'value' => 'Jane'],
            ['objectTypeId' => '0-1', 'name' => 'email', 'value' => 'jane@example.com'],
            ['objectTypeId' => '0-1', 'name' => 'interests', 'value' => 'events;offers'],
            ['objectTypeId' => '0-1', 'name' => 'existing_customer', 'value' => 'false'],
            ['objectTypeId' => '0-1', 'name' => 'callback_date', 'value' => '2026-12-01'],
            ['objectTypeId' => '0-1', 'name' => 'newsletter_opt_in', 'value' => 'true'],
        ], $body['fields']);
        self::assertSame(
            ['hutk' => str_repeat('ab', 16), 'pageUri' => 'https://shop.test/contact', 'pageName' => 'Contact'],
            $body['context']
        );
        self::assertSame([
            'consentToProcess' => true,
            'text' => 'I agree to the privacy policy & terms.',
            'communications' => [[
                'value' => true,
                'subscriptionTypeId' => 42,
                'text' => 'Send me news.',
            ]],
        ], $body['legalConsentOptions']['consent']);
        self::assertSame(1798761600000, $body['submittedAt']);
        self::assertStringNotContainsString('ipAddress', (string) json_encode($body));
    }

    #[Test]
    public function withoutNewsletterSettingsOnlyTheConsentIsSent(): void
    {
        $body = $this->builder('', null)->build($this->submission(false));

        self::assertNotContains('newsletter_opt_in', array_column($body['fields'], 'name'));
        self::assertArrayNotHasKey('communications', $body['legalConsentOptions']['consent']);
    }

    /**
     * @param string $newsletterProperty
     * @param int|null $subscriptionTypeId
     * @return PayloadBuilder
     */
    private function builder(string $newsletterProperty, ?int $subscriptionTypeId): PayloadBuilder
    {
        return new PayloadBuilder($this->createConfiguredStub(Config::class, [
            'getHubspotNewsletterProperty' => $newsletterProperty,
            'getHubspotSubscriptionTypeId' => $subscriptionTypeId,
            'getConsentText' => '<p>I agree to the <a href="{{store url="privacy"}}">privacy policy</a>'
                . ' &amp; terms.</p>',
            'getNewsletterText' => 'Send me <strong>news</strong>.',
        ]));
    }

    /**
     * @param bool $newsletter
     * @return SubmissionInterface
     */
    private function submission(bool $newsletter): SubmissionInterface
    {
        return $this->createConfiguredStub(SubmissionInterface::class, [
            'getStoreId' => 1,
            'getPayload' => [
                ['name' => 'firstname', 'label' => 'First name', 'type' => 'text', 'value' => 'Jane'],
                ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => 'jane@example.com'],
                ['name' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'value' => ''],
                ['name' => 'interests', 'label' => 'Interests', 'type' => 'checkbox_group',
                    'value' => ['events', 'offers']],
                ['name' => 'existing_customer', 'label' => 'Existing', 'type' => 'checkbox', 'value' => ''],
                ['name' => 'callback_date', 'label' => 'Date', 'type' => 'date', 'value' => '2026-12-01'],
            ],
            'isNewsletter' => $newsletter,
            'getHutk' => str_repeat('ab', 16),
            'getPageUrl' => 'https://shop.test/contact',
            'getPageTitle' => 'Contact',
            'getCreatedAt' => '2027-01-01 00:00:00',
        ]);
    }
}
