<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Delivery\Email;

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Escaper;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Api\Data\SubmissionInterface;

/**
 * Email template variables of a submission: scalars and arrays only (Base EmailSenderInterface), so the message can be
 * queued as JSON.
 *
 * - form.title, form.identifier
 * - fields: [{name, label, value, text}] in field order, values readable (ValueFormatter). `label` and `value` are
 *   HTML-escaped (`value` with <br> for line breaks): Magento's {{for}} loop outputs variables without escaping and
 *   ignores modifiers such as |escape. `text` is the plain, unescaped value (for plain-text templates only).
 * - submission.id, .created_at (store time), .page_url, .page_title, .newsletter (Yes/No), .customer (name or '')
 */
class TemplateVariables
{
    /**
     * @param ValueFormatter $valueFormatter
     * @param TimezoneInterface $timezone
     * @param CustomerRepositoryInterface $customerRepository
     * @param Escaper $escaper
     */
    public function __construct(
        private readonly ValueFormatter $valueFormatter,
        private readonly TimezoneInterface $timezone,
        private readonly CustomerRepositoryInterface $customerRepository,
        private readonly Escaper $escaper
    ) {
    }

    /**
     * Variables for the email template.
     *
     * @param SubmissionInterface $submission
     * @param FormInterface $form
     * @return array<string,mixed>
     */
    public function build(SubmissionInterface $submission, FormInterface $form): array
    {
        $fields = [];
        foreach ($submission->getPayload() as $entry) {
            $name = (string) ($entry['name'] ?? '');
            $text = $this->valueFormatter->format(
                $entry,
                $form->getFields()->get($name),
                $submission->getStoreId(),
                $submission->getCurrencyCode()
            );
            $fields[] = [
                'name' => $name,
                'label' => $this->escaper->escapeHtml((string) ($entry['label'] ?? $name)),
                'value' => nl2br($this->escaper->escapeHtml($text)),
                'text' => $text,
            ];
        }

        return [
            'form' => ['title' => $submission->getFormTitle(), 'identifier' => $submission->getFormIdentifier()],
            'fields' => $fields,
            'submission' => [
                'id' => (int) $submission->getSubmissionId(),
                'created_at' => $this->createdAt($submission),
                'page_url' => (string) $submission->getPageUrl(),
                'page_title' => (string) $submission->getPageTitle(),
                'newsletter' => $submission->isNewsletter() ? (string) __('Yes') : (string) __('No'),
                'customer' => $this->customerName($submission->getCustomerId()),
            ],
        ];
    }

    /**
     * Submit time in the store view's timezone.
     *
     * @param SubmissionInterface $submission
     * @return string
     */
    private function createdAt(SubmissionInterface $submission): string
    {
        $createdAt = $submission->getCreatedAt();
        if ($createdAt === null) {
            return '';
        }
        try {
            return $this->timezone->formatDateTime(
                new \DateTime($createdAt, new \DateTimeZone('UTC')),
                \IntlDateFormatter::MEDIUM,
                \IntlDateFormatter::SHORT
            );
        } catch (\Exception) {
            return $createdAt;
        }
    }

    /**
     * Name of the customer account, or ''.
     *
     * @param int|null $customerId
     * @return string
     */
    private function customerName(?int $customerId): string
    {
        if ($customerId === null) {
            return '';
        }
        try {
            $customer = $this->customerRepository->getById($customerId);
        } catch (LocalizedException) {
            return '';
        }

        return trim($customer->getFirstname() . ' ' . $customer->getLastname()) . ' (#' . $customerId . ')';
    }
}
