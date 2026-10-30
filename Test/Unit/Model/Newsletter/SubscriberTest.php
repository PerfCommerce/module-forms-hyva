<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Unit\Model\Newsletter;

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Validator\EmailAddress;
use Magento\Newsletter\Model\Subscriber as NewsletterSubscriber;
use Magento\Newsletter\Model\SubscriptionManagerInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Api\Data\SubmissionInterface;
use PerfCommerce\Forms\Model\Form\Field;
use PerfCommerce\Forms\Model\Form\FieldList;
use PerfCommerce\Forms\Model\Newsletter\Subscriber;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Subscriber::class)]
// The core subscriber is a partial mock (its status getter is magic), which PHPUnit counts as a mock.
#[AllowMockObjectsWithoutExpectations]
class SubscriberTest extends TestCase
{
    /**
     * @var string[]
     */
    private array $calls = [];

    #[Test]
    public function nothingHappensWithoutTheCheckbox(): void
    {
        self::assertNull($this->step()->execute($this->submission(false), $this->form()));
        self::assertSame([], $this->calls);
    }

    #[Test]
    public function aGuestSubscribesTheFormsEmail(): void
    {
        $note = $this->step()->execute($this->submission(), $this->form());

        self::assertSame('Newsletter: guest subscribed.', $note);
        self::assertSame(['subscribe:guest@example.com:1'], $this->calls);
    }

    #[Test]
    public function doubleOptInIsReported(): void
    {
        $note = $this->step(status: NewsletterSubscriber::STATUS_NOT_ACTIVE)
            ->execute($this->submission(), $this->form());

        self::assertSame('Newsletter: guest signed up, waiting for the confirmation email.', $note);
    }

    #[Test]
    public function aLoggedInCustomerSubscribesTheirAccount(): void
    {
        $note = $this->step()->execute($this->submission(true, 12), $this->form());

        self::assertSame('Newsletter: customer account subscribed.', $note);
        self::assertSame(['subscribeCustomer:12:1'], $this->calls);
    }

    #[Test]
    public function aGuestEmailOfACustomerAccountSubscribesThatAccount(): void
    {
        $this->step(existingCustomerId: 33)->execute($this->submission(), $this->form());

        self::assertSame(['subscribeCustomer:33:1'], $this->calls);
    }

    #[Test]
    public function storeSettingsAndMissingEmailPreventTheSignUp(): void
    {
        self::assertSame(
            'Newsletter: not subscribed, the newsletter is disabled for the store view.',
            $this->step(active: false)->execute($this->submission(), $this->form())
        );
        self::assertSame(
            'Newsletter: not subscribed, guest subscription is not allowed.',
            $this->step(guests: false)->execute($this->submission(), $this->form())
        );
        self::assertSame(
            'Newsletter: not subscribed, the submission has no valid email address.',
            $this->step()->execute($this->submission(true, null, ''), $this->form())
        );
        self::assertSame([], $this->calls);
    }

    /**
     * @param bool $active
     * @param bool $guests
     * @param int $status
     * @param int|null $existingCustomerId
     * @return Subscriber
     */
    private function step(
        bool $active = true,
        bool $guests = true,
        int $status = NewsletterSubscriber::STATUS_SUBSCRIBED,
        ?int $existingCustomerId = null
    ): Subscriber {
        // getSubscriberStatus() is a magic DataObject getter: a partial mock carrying the data.
        $result = $this->createPartialMock(NewsletterSubscriber::class, []);
        $result->setData('subscriber_status', $status);
        $manager = $this->createStub(SubscriptionManagerInterface::class);
        $manager->method('subscribe')->willReturnCallback(function (string $email, int $storeId) use ($result) {
            $this->calls[] = "subscribe:$email:$storeId";
            return $result;
        });
        $manager->method('subscribeCustomer')->willReturnCallback(function (int $id, int $storeId) use ($result) {
            $this->calls[] = "subscribeCustomer:$id:$storeId";
            return $result;
        });
        $config = $this->createStub(ScopeConfigInterface::class);
        $config->method('isSetFlag')->willReturnCallback(
            static fn (string $path): bool => $path === 'newsletter/general/active' ? $active : $guests
        );
        $customers = $this->createStub(CustomerRepositoryInterface::class);
        $existingCustomerId === null
            ? $customers->method('get')->willThrowException(new NoSuchEntityException())
            : $customers->method('get')->willReturn(
                $this->createConfiguredStub(CustomerInterface::class, ['getId' => $existingCustomerId])
            );
        $store = $this->createConfiguredStub(StoreInterface::class, ['getWebsiteId' => 1]);

        return new Subscriber(
            $manager,
            $config,
            $this->createConfiguredStub(StoreManagerInterface::class, ['getStore' => $store]),
            $customers,
            new EmailAddress()
        );
    }

    /**
     * @param bool $newsletter
     * @param int|null $customerId
     * @param string $email
     * @return SubmissionInterface
     */
    private function submission(
        bool $newsletter = true,
        ?int $customerId = null,
        string $email = 'guest@example.com'
    ): SubmissionInterface {
        return $this->createConfiguredStub(SubmissionInterface::class, [
            'isNewsletter' => $newsletter,
            'getStoreId' => 1,
            'getCustomerId' => $customerId,
            'getValue' => $email,
        ]);
    }

    /**
     * @return FormInterface
     */
    private function form(): FormInterface
    {
        return $this->createConfiguredStub(FormInterface::class, [
            'getFields' => new FieldList([new Field('email', 'Email', 'email')]),
        ]);
    }
}
