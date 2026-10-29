<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Delivery\HubSpot;

use Magento\Framework\HTTP\Client\CurlFactory;

/**
 * HubSpot Forms Submission API (v3, unauthenticated "integration" endpoint: portal ID + form GUID).
 */
class Client
{
    public const ENDPOINT = 'https://api.hsforms.com/submissions/v3/integration/submit/%s/%s';

    /**
     * @param CurlFactory $curlFactory
     * @param int $timeout Seconds
     */
    public function __construct(
        private readonly CurlFactory $curlFactory,
        private readonly int $timeout = 10
    ) {
    }

    /**
     * POST a submission.
     *
     * @param string $portalId
     * @param string $formGuid
     * @param array<string,mixed> $payload
     * @return ClientResponse
     */
    public function submit(string $portalId, string $formGuid, array $payload): ClientResponse
    {
        $curl = $this->curlFactory->create();
        $curl->setTimeout($this->timeout);
        $curl->addHeader('Content-Type', 'application/json');
        $curl->addHeader('Accept', 'application/json');
        try {
            $curl->post(
                sprintf(self::ENDPOINT, rawurlencode($portalId), rawurlencode($formGuid)),
                json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            );
        } catch (\Exception $e) {
            return new ClientResponse(0, '', $e->getMessage());
        }

        return new ClientResponse((int) $curl->getStatus(), (string) $curl->getBody());
    }
}
