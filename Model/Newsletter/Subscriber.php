<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Newsletter;

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Validator\EmailAddress;
use Magento\Newsletter\Model\Subscriber as NewsletterSubscriber;
use Magento\Newsletter\Model\SubscriptionManagerInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use PerfCommerce\Forms\Api\Data\FieldType;
use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Api\Data\SubmissionInterface;
use PerfCommerce\Forms\Model\Delivery\Step\StepInterface;

/**
 * Newsletter sign-up of a submission with the newsletter checkbox ticked (delivery step, runs before delivery).
 *
 * Same rules as core's subscribe controller: newsletter enabled for the store view; a logged-in customer subscribes
 * their account; a guest needs "Allow Guest Subscription", and a guest email that belongs to a customer account of the
 * website subscribes that account. SubscriptionManagerInterface applies "Need to Confirm" (double opt-in).
 */
class Subscriber implements StepInterface
{
    private const XML_PATH_ACTIVE = 'newsletter/general/active';

    /**
     * @param SubscriptionManagerInterface $subscriptionManager
     * @param ScopeConfigInterface $scopeConfig
     * @param StoreManagerInterface $storeManager
     * @param CustomerRepositoryInterface $customerRepository
     * @param EmailAddress $emailValidator
     */
    public function __construct(
        private readonly SubscriptionManagerInterface $subscriptionManager,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly StoreManagerInterface $storeManager,
        private readonly CustomerRepositoryInterface $customerRepository,
        private readonly EmailAddress $emailValidator
    ) {
    }

    /**
     * Subscribe; returns a note for the delivery log (no email addresses in it).
     *
     * @param SubmissionInterface $submission
     * @param FormInterface $form
     * @return string|null
     */
    public function execute(SubmissionInterface $submission, FormInterface $form): ?string
    {
        $storeId = $submission->getStoreId();
        if (!$submission->isNewsletter() || $storeId === null) {
            return null;
        }
        if (!$this->scopeConfig->isSetFlag(self::XML_PATH_ACTIVE, ScopeInterface::SCOPE_STORE, $storeId)) {
            return 'Newsletter: not subscribed, the newsletter is disabled for the store view.';
        }

        $customerId = $submission->getCustomerId();
        if ($customerId === null) {
            if (!$this->scopeConfig->isSetFlag(
                NewsletterSubscriber::XML_PATH_ALLOW_GUEST_SUBSCRIBE_FLAG,
                ScopeInterface::SCOPE_STORE,
                $storeId
            )) {
                return 'Newsletter: not subscribed, guest subscription is not allowed.';
            }
            $email = $this->email($submission, $form);
            if ($email === null) {
                return 'Newsletter: not subscribed, the submission has no valid email address.';
            }
            $customerId = $this->customerIdByEmail($email, $storeId);
            if ($customerId === null) {
                return $this->note($this->subscriptionManager->subscribe($email, $storeId), 'guest');
            }
        }

        return $this->note($this->subscriptionManager->subscribeCustomer($customerId, $storeId), 'customer account');
    }

    /**
     * The submitter's email: the first valid value of an email field.
     *
     * @param SubmissionInterface $submission
     * @param FormInterface $form
     * @return string|null
     */
    private function email(SubmissionInterface $submission, FormInterface $form): ?string
    {
        foreach ($form->getFields()->ofType(FieldType::Email) as $field) {
            $value = $submission->getValue($field->name);
            if (is_string($value) && $value !== '' && $this->emailValidator->isValid($value)) {
                return $value;
            }
        }

        return null;
    }

    /**
     * ID of the website's customer with this email, or null.
     *
     * @param string $email
     * @param int $storeId
     * @return int|null
     */
    private function customerIdByEmail(string $email, int $storeId): ?int
    {
        try {
            $websiteId = (int) $this->storeManager->getStore($storeId)->getWebsiteId();
            return (int) $this->customerRepository->get($email, $websiteId)->getId() ?: null;
        } catch (NoSuchEntityException) {
            return null;
        }
    }

    /**
     * Log note for the subscriber's status.
     *
     * @param NewsletterSubscriber $subscriber
     * @param string $who
     * @return string
     */
    private function note(NewsletterSubscriber $subscriber, string $who): string
    {
        return match ((int) $subscriber->getSubscriberStatus()) {
            NewsletterSubscriber::STATUS_SUBSCRIBED => sprintf('Newsletter: %s subscribed.', $who),
            NewsletterSubscriber::STATUS_NOT_ACTIVE, NewsletterSubscriber::STATUS_UNCONFIRMED => sprintf(
                'Newsletter: %s signed up, waiting for the confirmation email.',
                $who
            ),
            default => sprintf('Newsletter: %s not subscribed (status %d).', $who, $subscriber->getSubscriberStatus()),
        };
    }
}
