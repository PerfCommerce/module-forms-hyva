<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Delivery;

use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Exception\NoSuchEntityException;
use PerfCommerce\Forms\Api\SubmissionRepositoryInterface;
use Psr\Log\LoggerInterface;

/**
 * Handler of the perfcommerce.forms.process queue: delivers one submission, retrying transient failures in-process
 * (Processor retry delays). Never throws: Magento's consumer would reject the message without retrying anyway.
 */
class Consumer
{
    /**
     * @param SubmissionRepositoryInterface $submissionRepository
     * @param Processor $processor
     * @param State $appState
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly SubmissionRepositoryInterface $submissionRepository,
        private readonly Processor $processor,
        private readonly State $appState,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Process one queued submission.
     *
     * @param string $payload JSON {"submission_id": <id>}
     * @return void
     */
    public function process(string $payload): void
    {
        try {
            $data = json_decode($payload, true, 4, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $data = null;
        }
        $submissionId = is_array($data) ? (int) ($data['submission_id'] ?? 0) : 0;
        if ($submissionId <= 0) {
            $this->logger->error('PerfCommerce_Forms: queued submission dropped: malformed message.');
            return;
        }
        try {
            $submission = $this->submissionRepository->getById($submissionId);
        } catch (NoSuchEntityException) {
            $this->logger->warning('PerfCommerce_Forms: queued submission no longer exists.', [
                'submission' => $submissionId,
            ]);
            return;
        }

        // Consumers run in the "global" area; email templates render in the frontend area.
        $this->appState->emulateAreaCode(
            Area::AREA_FRONTEND,
            fn () => $this->processor->process($submission, true)
        );
    }
}
