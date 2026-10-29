<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Delivery;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Stdlib\DateTime\DateTime;
use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Api\Data\SubmissionInterface;
use PerfCommerce\Forms\Api\Data\SubmissionStatus;
use PerfCommerce\Forms\Api\SubmissionRepositoryInterface;
use PerfCommerce\Forms\Model\Delivery\Step\StepInterface;
use PerfCommerce\Forms\Model\Form\FormLoader;
use Psr\Log\LoggerInterface;

/**
 * Delivers a stored submission (DECISIONS D7): steps before delivery (newsletter sign-up), then the form's delivery
 * method; records the attempt, sets the status and, when the form doesn't store submissions, deletes a delivered one
 * (D8). Used by the queue consumer, the inline (synchronous) path and Resend. Never throws.
 */
class Processor
{
    /**
     * @param SubmissionRepositoryInterface $submissionRepository
     * @param FormLoader $formLoader
     * @param DeliveryPool $deliveryPool
     * @param DateTime $dateTime
     * @param LoggerInterface $logger
     * @param StepInterface[] $steps Run before delivery, in order (di.xml)
     * @param int[] $retryDelays Seconds before each retry of a retryable failure (only when retries are allowed)
     */
    public function __construct(
        private readonly SubmissionRepositoryInterface $submissionRepository,
        private readonly FormLoader $formLoader,
        private readonly DeliveryPool $deliveryPool,
        private readonly DateTime $dateTime,
        private readonly LoggerInterface $logger,
        private readonly array $steps = [],
        private readonly array $retryDelays = [2, 10]
    ) {
    }

    /**
     * Process one submission.
     *
     * @param SubmissionInterface $submission
     * @param bool $allowRetries Retry retryable failures with backoff (queue consumer only; never in a web request)
     * @param bool $runSteps Run the steps before delivery (false for Resend: the newsletter sign-up already happened)
     * @return bool Whether it was delivered
     */
    public function process(SubmissionInterface $submission, bool $allowRetries = false, bool $runSteps = true): bool
    {
        $form = $this->formLoader->load($submission);
        if ($form === null) {
            return $this->finish($submission, null, new DeliveryResult(false, 'The form no longer exists.'));
        }
        if ($runSteps) {
            foreach ($this->steps as $step) {
                $this->runStep($step, $submission, $form);
            }
        }
        $delivery = $this->deliveryPool->get($submission->getDeliveryMethod());
        if ($delivery === null) {
            return $this->finish($submission, $form, new DeliveryResult(
                false,
                sprintf('Unknown delivery method "%s".', $submission->getDeliveryMethod())
            ));
        }

        $delays = $allowRetries ? array_values($this->retryDelays) : [];
        for ($attempt = 0;; $attempt++) {
            $result = $this->attempt($delivery, $submission, $form);
            if ($result->success || !$result->retryable || !isset($delays[$attempt])) {
                return $this->finish($submission, $form, $result);
            }
            $submission->setAttempts($submission->getAttempts() + 1);
            $submission->addDeliveryLogEntry('retry', $result->message);
            $this->pause($delays[$attempt]);
        }
    }

    /**
     * One delivery attempt; an exception from a delivery becomes a failed, non-retryable result.
     *
     * @param DeliveryInterface $delivery
     * @param SubmissionInterface $submission
     * @param FormInterface $form
     * @return DeliveryResult
     */
    private function attempt(
        DeliveryInterface $delivery,
        SubmissionInterface $submission,
        FormInterface $form
    ): DeliveryResult {
        try {
            return $delivery->deliver($submission, $form);
        } catch (\Throwable $e) {
            $this->logger->error('PerfCommerce_Forms: delivery failed: ' . $e->getMessage(), [
                'submission' => $submission->getSubmissionId(),
                'exception' => $e,
            ]);
            return new DeliveryResult(false, 'Unexpected error: ' . $e->getMessage());
        }
    }

    /**
     * A step's failure is logged in the submission and doesn't stop the delivery.
     *
     * @param StepInterface $step
     * @param SubmissionInterface $submission
     * @param FormInterface $form
     * @return void
     */
    private function runStep(StepInterface $step, SubmissionInterface $submission, FormInterface $form): void
    {
        try {
            $note = $step->execute($submission, $form);
        } catch (\Throwable $e) {
            $this->logger->error('PerfCommerce_Forms: step failed: ' . $e->getMessage(), [
                'submission' => $submission->getSubmissionId(),
                'exception' => $e,
            ]);
            $note = 'Step failed: ' . $e->getMessage();
        }
        if ($note !== null) {
            $submission->addDeliveryLogEntry('info', $note);
        }
    }

    /**
     * Record the attempt and save (or delete a delivered submission of a form that doesn't store them).
     *
     * @param SubmissionInterface $submission
     * @param FormInterface|null $form
     * @param DeliveryResult $result
     * @return bool
     */
    private function finish(SubmissionInterface $submission, ?FormInterface $form, DeliveryResult $result): bool
    {
        $submission->setAttempts($submission->getAttempts() + 1);
        $submission->addDeliveryLogEntry($result->success ? 'delivered' : 'failed', $result->message);
        $submission->setStatus($result->success ? SubmissionStatus::Delivered->value : SubmissionStatus::Failed->value);
        if ($result->success) {
            $submission->setDeliveredAt($this->dateTime->gmtDate());
        }
        try {
            if ($result->success && $form !== null && !$form->isStoreSubmissions()) {
                $this->submissionRepository->delete($submission);
            } else {
                $this->submissionRepository->save($submission);
            }
        } catch (LocalizedException $e) {
            $this->logger->error('PerfCommerce_Forms: could not save the delivery state: ' . $e->getMessage(), [
                'submission' => $submission->getSubmissionId(),
            ]);
        }
        if (!$result->success) {
            $this->logger->warning('PerfCommerce_Forms: submission not delivered: ' . $result->message, [
                'submission' => $submission->getSubmissionId(),
                'form' => $submission->getFormIdentifier(),
            ]);
        }

        return $result->success;
    }

    /**
     * Wait before the next attempt.
     *
     * @param int $seconds
     * @return void
     */
    private function pause(int $seconds): void
    {
        if ($seconds > 0) {
            // phpcs:ignore Magento2.Functions.DiscouragedFunction -- retry backoff in a CLI queue consumer
            sleep($seconds);
        }
    }
}
