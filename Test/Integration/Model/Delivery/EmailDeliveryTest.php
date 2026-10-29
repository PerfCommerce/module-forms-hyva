<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Integration\Model\Delivery;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Mail\EmailMessageInterface as MailMessageInterface;
use Magento\Framework\Mail\Template\TransportBuilderFactory;
use Magento\Framework\MessageQueue\ConsumerFactory;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\Mail\Template\TransportBuilderMock;
use Magento\TestFramework\ObjectManager;
use PerfCommerce\Base\Api\EmailSenderInterface;
use PerfCommerce\Base\Model\Email\Sender;
use PerfCommerce\Base\Model\Email\SyncSender;
use PerfCommerce\Forms\Api\SubmissionRepositoryInterface;
use PerfCommerce\Forms\Model\Delivery\Consumer;
use PerfCommerce\Forms\Model\Delivery\DeliveryPool;
use PerfCommerce\Forms\Model\Delivery\Dispatcher;
use PerfCommerce\Forms\Model\Delivery\Email\EmailDelivery;
use PerfCommerce\Forms\Model\Delivery\Processor;
use PerfCommerce\Forms\Model\Submission\RequestContext;
use PerfCommerce\Forms\Model\Submission\SubmitResult;
use PerfCommerce\Forms\Model\Submission\SubmitService;
use PerfCommerce\Forms\Test\Integration\FormTestData;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Email delivery through PerfCommerce Base's sender (Base in sync mode, so the message can be read), inline and through
 * the perfcommerce.forms.process queue.
 */
#[CoversClass(EmailDelivery::class)]
#[CoversClass(Processor::class)]
#[CoversClass(Dispatcher::class)]
#[CoversClass(Consumer::class)]
#[AppArea('frontend')]
#[DbIsolation(true)]
class EmailDeliveryTest extends TestCase
{
    private const QUEUE = 'perfcommerce.forms.process';

    /**
     * Instances rebuilt per test, so they pick up the stubbed TransportBuilderFactory and the test's config.
     */
    private const SHARED_CLASSES = [
        EmailSenderInterface::class, Sender::class, SyncSender::class, TransportBuilderFactory::class,
        EmailDelivery::class, DeliveryPool::class, Processor::class, Dispatcher::class, Consumer::class,
        SubmitService::class,
    ];

    /**
     * @var ObjectManager
     */
    private $objectManager;

    /**
     * @var TransportBuilderMock
     */
    private $transportBuilder;

    protected function setUp(): void
    {
        /** @var ObjectManager $objectManager */
        $objectManager = Bootstrap::getObjectManager();
        $this->objectManager = $objectManager;
        $this->transportBuilder = $this->objectManager->get(TransportBuilderMock::class);
        $this->transportBuilder->clean();
        $factory = $this->createStub(TransportBuilderFactory::class);
        $factory->method('create')->willReturn($this->transportBuilder);
        $this->resetSharedInstances();
        $this->objectManager->addSharedInstance($factory, TransportBuilderFactory::class);
        $this->deleteQueuedMessages();
    }

    protected function tearDown(): void
    {
        $this->resetSharedInstances();
        $this->transportBuilder->clean();
    }

    #[Test]
    #[Config('perfcommerce_base/email/async', 0)]
    #[Config('perfcommerce_forms/delivery/async', 0)]
    public function inlineDeliverySendsTheEmailWithReadableEscapedValuesAndReplyTo(): void
    {
        FormTestData::create('contact', [
            'email_to' => 'team@example.com, sales@example.com',
            'email_cc' => 'cc@example.com',
            'email_reply_to_mode' => 'field',
            'email_reply_to_field' => 'email',
        ]);

        $result = $this->submit('contact', [
            'name' => 'Jane <b>Doe</b>', 'email' => 'jane@example.com', 'topic' => 'support',
            'message' => "Line one\nLine two",
        ]);

        /** @var MailMessageInterface|null $message */
        $message = $this->transportBuilder->getSentMessage();
        self::assertNotNull($message, 'sent during the request');
        self::assertSame('New submission: Form contact', $message->getSubject());
        self::assertSame(['team@example.com', 'sales@example.com'], $this->emails($message->getTo()));
        self::assertSame(['cc@example.com'], $this->emails($message->getCc()));
        self::assertSame(['jane@example.com'], $this->emails($message->getReplyTo()));
        $body = quoted_printable_decode($message->getBodyText());
        self::assertStringContainsString('Jane &lt;b&gt;Doe&lt;/b&gt;', $body, 'submitted HTML is escaped');
        self::assertStringNotContainsString('<b>Doe</b>', $body);
        self::assertStringContainsString('>Support<', $body, 'the option label, not the value');
        self::assertMatchesRegularExpression('#Line one<br\s*/?>\s*Line two#', $body);

        $submission = $this->objectManager->get(SubmissionRepositoryInterface::class)
            ->getById((int) $result->submissionId);
        self::assertSame('delivered', $submission->getStatus());
        self::assertSame('Email handed to the mail server.', $submission->getDeliveryLog()[0]['message']);
        self::assertSame(0, $this->countQueuedMessages());
    }

    #[Test]
    #[Config('perfcommerce_base/email/async', 0)]
    #[Config('perfcommerce_forms/delivery/async', 1)]
    public function asyncDeliveryQueuesTheSubmissionAndTheConsumerSendsIt(): void
    {
        FormTestData::create('contact');

        $result = $this->submit('contact', ['name' => 'Jane', 'email' => 'jane@example.com', 'message' => 'Hi']);

        self::assertNull($this->transportBuilder->getSentMessage(), 'nothing is sent during the request');
        self::assertSame(1, $this->countQueuedMessages());
        $repository = $this->objectManager->get(SubmissionRepositoryInterface::class);
        self::assertSame('pending', $repository->getById((int) $result->submissionId)->getStatus());

        $this->objectManager->get(ConsumerFactory::class)->get(self::QUEUE)->process(1);

        self::assertNotNull($this->transportBuilder->getSentMessage());
        self::assertSame(0, $this->countQueuedMessages());
        self::assertSame('delivered', $repository->getById((int) $result->submissionId)->getStatus());
    }

    #[Test]
    #[Config('perfcommerce_base/email/async', 0)]
    #[Config('perfcommerce_forms/delivery/async', 0)]
    public function aDeliveredSubmissionOfAFormThatDoesNotStoreSubmissionsIsDeleted(): void
    {
        FormTestData::create('nostore', ['store_submissions' => 0]);

        $result = $this->submit('nostore', ['name' => 'Jane', 'email' => 'jane@example.com', 'message' => 'Hi']);

        self::assertTrue($result->isSuccess());
        self::assertNotNull($this->transportBuilder->getSentMessage());
        $this->expectException(NoSuchEntityException::class);
        $this->objectManager->get(SubmissionRepositoryInterface::class)->getById((int) $result->submissionId);
    }

    /**
     * Submit through the service (past the controller's form key check).
     *
     * @param string $identifier
     * @param array<string,mixed> $values
     * @return SubmitResult
     */
    private function submit(string $identifier, array $values): SubmitResult
    {
        $result = $this->objectManager->get(SubmitService::class)->submit(
            ['form' => $identifier, 'consent' => true, 'values' => $values],
            new RequestContext(1, null, '10.9.' . random_int(0, 255) . '.' . random_int(1, 254), 'USD')
        );
        self::assertTrue($result->isSuccess(), json_encode($result->toArray()));

        return $result;
    }

    /**
     * Addresses of a header.
     *
     * @param \Magento\Framework\Mail\Address[]|null $addresses
     * @return string[]
     */
    private function emails(?array $addresses): array
    {
        return array_map(static fn ($address): string => (string) $address->getEmail(), $addresses ?? []);
    }

    /**
     * Messages waiting in our queue (MysqlMq statuses new, in progress, retry required).
     *
     * @return int
     */
    private function countQueuedMessages(): int
    {
        $connection = $this->objectManager->get(ResourceConnection::class)->getConnection();
        $select = $connection->select()
            ->from(['s' => $connection->getTableName('queue_message_status')], ['COUNT(*)'])
            ->join(['q' => $connection->getTableName('queue')], 'q.id = s.queue_id', [])
            ->where('q.name = ?', self::QUEUE)
            ->where('s.status IN (?)', [2, 3, 5]);

        return (int) $connection->fetchOne($select);
    }

    /**
     * Empty our queue.
     *
     * @return void
     */
    private function deleteQueuedMessages(): void
    {
        $connection = $this->objectManager->get(ResourceConnection::class)->getConnection();
        $queueId = $connection->fetchOne(
            $connection->select()->from($connection->getTableName('queue'), ['id'])->where('name = ?', self::QUEUE)
        );
        self::assertNotFalse($queueId, 'Queue ' . self::QUEUE . ' should exist (MysqlMq recurring setup).');
        $connection->delete($connection->getTableName('queue_message_status'), ['queue_id = ?' => $queueId]);
    }

    /**
     * Drop the shared instances that depend on the test setup.
     *
     * @return void
     */
    private function resetSharedInstances(): void
    {
        foreach (self::SHARED_CLASSES as $class) {
            $this->objectManager->removeSharedInstance($class);
        }
    }
}
