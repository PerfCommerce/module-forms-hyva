<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Unit\Model\Delivery;

use Magento\Framework\MessageQueue\PublisherInterface;
use PerfCommerce\Forms\Api\Data\SubmissionInterface;
use PerfCommerce\Forms\Model\Config;
use PerfCommerce\Forms\Model\Delivery\Dispatcher;
use PerfCommerce\Forms\Model\Delivery\Processor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

#[CoversClass(Dispatcher::class)]
class DispatcherTest extends TestCase
{
    #[Test]
    public function asyncPublishesTheSubmissionIdAndDoesNotProcess(): void
    {
        $publisher = $this->createMock(PublisherInterface::class);
        $publisher->expects(self::once())->method('publish')
            ->with('perfcommerce.forms.process', '{"submission_id":7}');
        $processor = $this->createMock(Processor::class);
        $processor->expects(self::never())->method('process');

        (new Dispatcher($this->config(true), $publisher, $processor, new NullLogger()))->dispatch($this->submission());
    }

    #[Test]
    public function syncProcessesRightAway(): void
    {
        $publisher = $this->createMock(PublisherInterface::class);
        $publisher->expects(self::never())->method('publish');
        $processor = $this->createMock(Processor::class);
        $processor->expects(self::once())->method('process');

        (new Dispatcher($this->config(false), $publisher, $processor, new NullLogger()))->dispatch($this->submission());
    }

    #[Test]
    public function aBrokenQueueFallsBackToProcessingRightAway(): void
    {
        $publisher = $this->createStub(PublisherInterface::class);
        $publisher->method('publish')->willThrowException(new \RuntimeException('AMQP down'));
        $processor = $this->createMock(Processor::class);
        $processor->expects(self::once())->method('process');

        (new Dispatcher($this->config(true), $publisher, $processor, new NullLogger()))->dispatch($this->submission());
    }

    /**
     * @param bool $async
     * @return Config
     */
    private function config(bool $async): Config
    {
        return $this->createConfiguredStub(Config::class, ['isAsync' => $async]);
    }

    /**
     * @return SubmissionInterface
     */
    private function submission(): SubmissionInterface
    {
        return $this->createConfiguredStub(SubmissionInterface::class, ['getSubmissionId' => 7]);
    }
}
