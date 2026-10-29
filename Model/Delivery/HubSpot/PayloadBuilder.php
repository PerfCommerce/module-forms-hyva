<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Delivery\HubSpot;

use PerfCommerce\Forms\Api\Data\FieldType;
use PerfCommerce\Forms\Api\Data\SubmissionInterface;
use PerfCommerce\Forms\Model\Config;

/**
 * Body for HubSpot's Forms Submission API from a stored (validated) submission.
 *
 * - fields: one contact property (objectTypeId 0-1) per non-empty field, named like the form field (the admin notice
 *   asks for HubSpot's internal property names); checkbox groups as "a;b", single checkboxes as "true"/"false", dates
 *   as YYYY-MM-DD; plus the configured newsletter property ("true"/"false").
 * - context: hutk (visitor cookie), pageUri, pageName. No IP address (not stored, DECISIONS D2).
 * - legalConsentOptions.consent: consentToProcess with the consent text, and the newsletter as a communication when a
 *   subscription type ID is configured.
 */
class PayloadBuilder
{
    /**
     * @param Config $config
     */
    public function __construct(
        private readonly Config $config
    ) {
    }

    /**
     * The request body.
     *
     * @param SubmissionInterface $submission
     * @return array<string,mixed>
     */
    public function build(SubmissionInterface $submission): array
    {
        $storeId = (int) $submission->getStoreId();
        $fields = [];
        foreach ($submission->getPayload() as $entry) {
            $value = $this->value($entry);
            if ($value !== '') {
                $fields[] = ['objectTypeId' => '0-1', 'name' => (string) $entry['name'], 'value' => $value];
            }
        }
        $newsletterProperty = $this->config->getHubspotNewsletterProperty($storeId);
        if ($newsletterProperty !== '') {
            $fields[] = [
                'objectTypeId' => '0-1',
                'name' => $newsletterProperty,
                'value' => $submission->isNewsletter() ? 'true' : 'false',
            ];
        }

        $body = ['fields' => $fields, 'context' => $this->context($submission), 'legalConsentOptions' => [
            'consent' => $this->consent($submission, $storeId),
        ]];
        $submittedAt = $this->submittedAt($submission);
        if ($submittedAt !== null) {
            $body['submittedAt'] = $submittedAt;
        }

        return $body;
    }

    /**
     * HubSpot value of a payload entry ('' = leave out).
     *
     * @param array<string,mixed> $entry
     * @return string
     */
    private function value(array $entry): string
    {
        $value = $entry['value'] ?? '';
        if (is_array($value)) {
            return implode(';', array_map('strval', $value));
        }
        if (($entry['type'] ?? '') === FieldType::Checkbox->value) {
            return $value === '1' ? 'true' : 'false';
        }

        return (string) $value;
    }

    /**
     * Context of the submission.
     *
     * @param SubmissionInterface $submission
     * @return array<string,string>
     */
    private function context(SubmissionInterface $submission): array
    {
        return array_filter([
            'hutk' => (string) $submission->getHutk(),
            'pageUri' => (string) $submission->getPageUrl(),
            'pageName' => (string) $submission->getPageTitle(),
        ], static fn (string $value): bool => $value !== '');
    }

    /**
     * Legal consent (texts as plain text from the store view's configuration).
     *
     * @param SubmissionInterface $submission
     * @param int $storeId
     * @return array<string,mixed>
     */
    private function consent(SubmissionInterface $submission, int $storeId): array
    {
        $consent = [
            'consentToProcess' => true,
            'text' => $this->plainText($this->config->getConsentText($storeId)),
        ];
        $subscriptionTypeId = $this->config->getHubspotSubscriptionTypeId($storeId);
        if ($subscriptionTypeId !== null) {
            $consent['communications'] = [[
                'value' => $submission->isNewsletter(),
                'subscriptionTypeId' => $subscriptionTypeId,
                'text' => $this->plainText($this->config->getNewsletterText($storeId)),
            ]];
        }

        return $consent;
    }

    /**
     * Submit time as a Unix timestamp in milliseconds.
     *
     * @param SubmissionInterface $submission
     * @return int|null
     */
    private function submittedAt(SubmissionInterface $submission): ?int
    {
        $createdAt = $submission->getCreatedAt();
        if ($createdAt === null) {
            return null;
        }
        $time = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $createdAt, new \DateTimeZone('UTC'));

        return $time === false ? null : $time->getTimestamp() * 1000;
    }

    /**
     * Configuration HTML as plain text (CMS directives removed).
     *
     * @param string $html
     * @return string
     */
    private function plainText(string $html): string
    {
        $text = (string) preg_replace('/\{\{[^}]*\}\}/', '', $html);
        // phpcs:ignore Magento2.Functions.DiscouragedFunction -- plain text for HubSpot, not output into HTML
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/', ' ', $text));
    }
}
