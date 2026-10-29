<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Unit\Model\Delivery;

use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Api\Data\SubmissionInterface;
use PerfCommerce\Forms\Api\SubmissionRepositoryInterface;
use PerfCommerce\Forms\Model\Delivery\DeliveryInterface;
use PerfCommerce\Forms\Model\Delivery\DeliveryPool;
use PerfCommerce\Forms\Model\Delivery\DeliveryResult;
use PerfCommerce\Forms\Model\Delivery\Processor;
use PerfCommerce\Forms\Model\Delivery\Step\StepInterface;
use PerfCommerce\Forms\Model\Form\FormLoader;
use PerfCommerce\Forms\Model\ResourceModel\Submission as SubmissionResource;
use PerfCommerce\Forms\Model\Submission;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

#[CoversClass(Processor::class)]
#[CoversClass(DeliveryPool::class)]
// Magento's unit ObjectManager helper creates mocks for the submission model's context dependencies.
#[AllowMockObjectsWithoutExpectations]
class ProcessorTest extends TestCase
{
    /**
     * @var string[]
     */
    private array $repositoryCalls = [];

    #[Test]
    public function aDeliveredSubmissionIsMarkedAndSaved(): void
    {
        $submission = $this->submission();
        $delivered = $this->processor([new DeliveryResult(true, 'Sent.')])->process($submission);

        self::assertTrue($delivered);
        self::assertSame('delivered', $submission->getStatus());
        self::assertSame(1, $submission->getAttempts());
        self::assertSame('2026-10-29 12:00:00', $submission->getDeliveredAt());
        self::assertSame(['delivered: Sent.'], $this->log($submission));
        self::assertSame(['save'], $this->repositoryCalls);
    }

    #[Test]
    public function aDeliveredSubmissionOfAFormThatDoesNotStoreThemIsDeleted(): void
    {
        $submission = $this->submission();
        $this->processor([new DeliveryResult(true, 'Sent.')], storeSubmissions: false)->process($submission);

        self::assertSame(['delete'], $this->repositoryCalls);
    }

    #[Test]
    public function aFailedSubmissionIsKeptEvenWhenTheFormDoesNotStoreThem(): void
    {
        $submission = $this->submission();
        $delivered = $this->processor([new DeliveryResult(false, 'Rejected.')], storeSubmissions: false)
            ->process($submission);

        self::assertFalse($delivered);
        self::assertSame('failed', $submission->getStatus());
        self::assertNull($submission->getDeliveredAt());
        self::assertSame(['save'], $this->repositoryCalls);
    }

    #[Test]
    public function retryableFailuresAreRetriedOnlyWhenAllowed(): void
    {
        $results = [new DeliveryResult(false, 'Timeout.', true), new DeliveryResult(false, '503.', true),
            new DeliveryResult(true, 'Sent.')];

        $submission = $this->submission();
        self::assertTrue($this->processor($results)->process($submission, true));
        self::assertSame(['retry: Timeout.', 'retry: 503.', 'delivered: Sent.'], $this->log($submission));
        self::assertSame(3, $submission->getAttempts());

        $inline = $this->submission();
        self::assertFalse($this->processor($results)->process($inline));
        self::assertSame(['failed: Timeout.'], $this->log($inline), 'no retries in a web request');
    }

    #[Test]
    public function retriesStopAfterTheConfiguredDelays(): void
    {
        $submission = $this->submission();
        $results = array_fill(0, 5, new DeliveryResult(false, 'Timeout.', true));

        self::assertFalse($this->processor($results)->process($submission, true));
        self::assertSame(['retry: Timeout.', 'retry: Timeout.', 'failed: Timeout.'], $this->log($submission));
    }

    #[Test]
    public function stepsRunBeforeDeliveryAndTheirFailuresDoNotStopIt(): void
    {
        $submission = $this->submission();
        $steps = [
            $this->step(static fn (): string => 'Subscribed to the newsletter.'),
            $this->step(static fn () => throw new \RuntimeException('boom')),
            $this->step(static fn (): ?string => null),
        ];

        $this->processor([new DeliveryResult(true, 'Sent.')], steps: $steps)->process($submission);

        self::assertSame(
            ['info: Subscribed to the newsletter.', 'info: Step failed: boom', 'delivered: Sent.'],
            $this->log($submission)
        );

        $resent = $this->submission();
        $this->processor([new DeliveryResult(true, 'Sent.')], steps: $steps)->process($resent, false, false);
        self::assertSame(['delivered: Sent.'], $this->log($resent), 'Resend skips the steps');
    }

    #[Test]
    public function aMissingFormUnknownMethodOrExceptionFails(): void
    {
        $noForm = $this->submission();
        self::assertFalse($this->processor([], formExists: false)->process($noForm));
        self::assertSame(['failed: The form no longer exists.'], $this->log($noForm));

        $unknown = $this->submission('fax');
        self::assertFalse($this->processor([])->process($unknown));
        self::assertSame(['failed: Unknown delivery method "fax".'], $this->log($unknown));

        $throwing = $this->submission();
        self::assertFalse($this->processor([new \LogicException('bad')])->process($throwing, true));
        self::assertSame(['failed: Unexpected error: bad'], $this->log($throwing));
    }

    /**
     * Processor with an email delivery returning (or throwing) the given results in turn; no retry pauses.
     *
     * @param array<int, DeliveryResult|\Throwable> $results
     * @param bool $storeSubmissions
     * @param bool $formExists
     * @param StepInterface[] $steps
     * @return Processor
     */
    private function processor(
        array $results,
        bool $storeSubmissions = true,
        bool $formExists = true,
        array $steps = []
    ): Processor {
        $this->repositoryCalls = [];
        $repository = $this->createStub(SubmissionRepositoryInterface::class);
        $repository->method('save')->willReturnCallback(function (SubmissionInterface $submission) {
            $this->repositoryCalls[] = 'save';
            return $submission;
        });
        $repository->method('delete')->willReturnCallback(function (): void {
            $this->repositoryCalls[] = 'delete';
        });
        $form = $this->createConfiguredStub(FormInterface::class, ['isStoreSubmissions' => $storeSubmissions]);
        $loader = $this->createConfiguredStub(FormLoader::class, ['load' => $formExists ? $form : null]);
        $delivery = $this->createStub(DeliveryInterface::class);
        $delivery->method('deliver')->willReturnCallback(static function () use (&$results): DeliveryResult {
            $result = array_shift($results);
            if ($result instanceof \Throwable) {
                throw $result;
            }
            return $result;
        });

        return new Processor(
            $repository,
            $loader,
            new DeliveryPool(['email' => $delivery]),
            $this->createConfiguredStub(DateTime::class, ['gmtDate' => '2026-10-29 12:00:00']),
            new NullLogger(),
            $steps,
            [0, 0]
        );
    }

    /**
     * A step running the callback.
     *
     * @param callable $callback
     * @return StepInterface
     */
    private function step(callable $callback): StepInterface
    {
        $step = $this->createStub(StepInterface::class);
        $step->method('execute')->willReturnCallback($callback);

        return $step;
    }

    /**
     * New pending submission.
     *
     * @param string $method
     * @return Submission
     */
    private function submission(string $method = 'email'): Submission
    {
        $resource = $this->createConfiguredStub(SubmissionResource::class, ['getIdFieldName' => 'submission_id']);
        /** @var Submission $submission */
        $submission = (new ObjectManager($this))->getObject(Submission::class, ['resource' => $resource]);
        $submission->setData(['submission_id' => 5, 'status' => 'pending', 'delivery_method' => $method]);

        return $submission;
    }

    /**
     * Delivery log as "status: message".
     *
     * @param SubmissionInterface $submission
     * @return string[]
     */
    private function log(SubmissionInterface $submission): array
    {
        return array_map(
            static fn (array $entry): string => $entry['status'] . ': ' . $entry['message'],
            $submission->getDeliveryLog()
        );
    }
}
