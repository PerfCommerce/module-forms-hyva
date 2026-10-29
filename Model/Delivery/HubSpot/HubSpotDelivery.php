<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Delivery\HubSpot;

use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Api\Data\SubmissionInterface;
use PerfCommerce\Forms\Model\Config;
use PerfCommerce\Forms\Model\Delivery\DeliveryInterface;
use PerfCommerce\Forms\Model\Delivery\DeliveryResult;

/**
 * Server-side delivery to HubSpot's Forms Submission API, after our validation and reCAPTCHA (never from the browser).
 *
 * 2xx = delivered; 4xx (except 429) = failed with HubSpot's error messages, not retried (the data or the setup must
 * change); 429, 5xx and network errors are retryable (the queue consumer retries, Processor).
 */
class HubSpotDelivery implements DeliveryInterface
{
    /**
     * @param Config $config
     * @param PayloadBuilder $payloadBuilder
     * @param Client $client
     */
    public function __construct(
        private readonly Config $config,
        private readonly PayloadBuilder $payloadBuilder,
        private readonly Client $client
    ) {
    }

    /**
     * @inheritDoc
     */
    public function deliver(SubmissionInterface $submission, FormInterface $form): DeliveryResult
    {
        $portalId = $this->config->getHubspotPortalId((int) $submission->getStoreId());
        if ($portalId === '') {
            return new DeliveryResult(false, 'The HubSpot portal ID is not configured for this website.');
        }
        $formGuid = (string) $form->getHubspotFormGuid();
        if ($formGuid === '') {
            return new DeliveryResult(false, 'The form has no HubSpot form GUID.');
        }

        $response = $this->client->submit($portalId, $formGuid, $this->payloadBuilder->build($submission));
        if ($response->status >= 200 && $response->status < 300) {
            return new DeliveryResult(true, sprintf('Accepted by HubSpot (HTTP %d).', $response->status));
        }
        if ($response->status === 0) {
            return new DeliveryResult(false, 'HubSpot could not be reached: ' . $response->error, true);
        }

        return new DeliveryResult(
            false,
            sprintf('HubSpot answered HTTP %d: %s', $response->status, $this->errors($response->body)),
            $response->status === 429 || $response->status >= 500
        );
    }

    /**
     * HubSpot's error messages from a response body.
     *
     * @param string $body
     * @return string
     */
    private function errors(string $body): string
    {
        try {
            $data = json_decode($body, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return mb_substr(trim(strip_tags($body)), 0, 300);
        }
        $messages = [];
        foreach (is_array($data) && is_array($data['errors'] ?? null) ? $data['errors'] : [] as $error) {
            if (is_array($error) && isset($error['message'])) {
                $messages[] = (string) $error['message'];
            }
        }
        if (!$messages && is_array($data) && isset($data['message'])) {
            $messages[] = (string) $data['message'];
        }

        return mb_substr(implode(' ', $messages) ?: 'no details', 0, 500);
    }
}
