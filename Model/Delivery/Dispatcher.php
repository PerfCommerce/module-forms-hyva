<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Delivery;

use Magento\Framework\MessageQueue\PublisherInterface;
use PerfCommerce\Forms\Api\Data\SubmissionInterface;
use PerfCommerce\Forms\Model\Config;
use Psr\Log\LoggerInterface;

/**
 * Hands a stored submission over for delivery (DECISIONS D7): to the perfcommerce.forms.process queue when delivery is
 * asynchronous (default), otherwise — or when publishing fails — processes it right away. Never throws, so the
 * shopper's success answer doesn't depend on delivery.
 */
class Dispatcher
{
    public const TOPIC = 'perfcommerce.forms.process';

    /**
     * @param Config $config
     * @param PublisherInterface $publisher
     * @param Processor $processor
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly Config $config,
        private readonly PublisherInterface $publisher,
        private readonly Processor $processor,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Queue or process.
     *
     * @param SubmissionInterface $submission
     * @return void
     */
    public function dispatch(SubmissionInterface $submission): void
    {
        if ($this->config->isAsync()) {
            try {
                $this->publisher->publish(
                    self::TOPIC,
                    json_encode(['submission_id' => (int) $submission->getSubmissionId()], JSON_THROW_ON_ERROR)
                );
                return;
            } catch (\Throwable $e) {
                $this->logger->warning(
                    'PerfCommerce_Forms: could not queue a submission, delivering it now: ' . $e->getMessage(),
                    ['submission' => $submission->getSubmissionId()]
                );
            }
        }
        $this->processor->process($submission);
    }
}
