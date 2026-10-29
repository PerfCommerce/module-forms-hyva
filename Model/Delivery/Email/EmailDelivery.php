<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Delivery\Email;

use Magento\Framework\Validator\EmailAddress;
use Magento\Store\Model\App\Emulation;
use PerfCommerce\Base\Api\Data\AddressInterface;
use PerfCommerce\Base\Api\Data\AddressInterfaceFactory;
use PerfCommerce\Base\Api\Data\EmailMessageInterfaceFactory;
use PerfCommerce\Base\Api\Data\SenderIdentity;
use PerfCommerce\Base\Api\EmailSenderInterface;
use PerfCommerce\Base\Model\Config as BaseConfig;
use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Api\Data\ReplyToMode;
use PerfCommerce\Forms\Api\Data\SubmissionInterface;
use PerfCommerce\Forms\Model\Delivery\DeliveryInterface;
use PerfCommerce\Forms\Model\Delivery\DeliveryResult;
use PerfCommerce\Forms\Model\Form\EmailList;

/**
 * Email delivery through PerfCommerce Base's EmailSenderInterface (owner's decision): Base's "Send Asynchronously"
 * decides between its queue and sending right away. send() never throws; mail server failures are logged by Base
 * (var/log/perfcommerce_email.log), so "delivered" here means "accepted by the mail sender".
 */
class EmailDelivery implements DeliveryInterface
{
    /**
     * @param EmailSenderInterface $emailSender
     * @param EmailMessageInterfaceFactory $messageFactory
     * @param AddressInterfaceFactory $addressFactory
     * @param TemplateVariables $templateVariables
     * @param EmailList $emailList
     * @param EmailAddress $emailValidator
     * @param Emulation $emulation
     * @param BaseConfig $baseConfig
     */
    public function __construct(
        private readonly EmailSenderInterface $emailSender,
        private readonly EmailMessageInterfaceFactory $messageFactory,
        private readonly AddressInterfaceFactory $addressFactory,
        private readonly TemplateVariables $templateVariables,
        private readonly EmailList $emailList,
        private readonly EmailAddress $emailValidator,
        private readonly Emulation $emulation,
        private readonly BaseConfig $baseConfig
    ) {
    }

    /**
     * @inheritDoc
     */
    public function deliver(SubmissionInterface $submission, FormInterface $form): DeliveryResult
    {
        $storeId = $submission->getStoreId();
        if ($storeId === null) {
            return new DeliveryResult(false, 'The store view of the submission no longer exists.');
        }
        $to = $this->addresses($form->getEmailTo());
        if ($to === []) {
            return new DeliveryResult(false, 'The form has no valid recipient.');
        }

        // Readable values (option labels, dates, amounts, Yes/No) in the store view's locale. The emulation ends before
        // sending: Magento's email template starts its own, which doesn't nest.
        $this->emulation->startEnvironmentEmulation($storeId, 'frontend', true);
        try {
            $variables = $this->templateVariables->build($submission, $form);
        } finally {
            $this->emulation->stopEnvironmentEmulation();
        }

        $this->emailSender->send($this->messageFactory->create([
            'storeId' => $storeId,
            'templateIdentifier' => $form->getEmailTemplate(),
            'senderIdentity' => SenderIdentity::tryFrom($form->getEmailSender()) ?? SenderIdentity::General,
            'to' => $to,
            'templateVars' => $variables,
            'cc' => $this->addresses($form->getEmailCc()),
            'bcc' => $this->addresses($form->getEmailBcc()),
            'replyTo' => $this->replyTo($submission, $form),
        ]));

        return new DeliveryResult(true, $this->baseConfig->isEmailAsync()
            ? 'Email queued by the PerfCommerce email sender.'
            : 'Email handed to the mail server.');
    }

    /**
     * Address objects for a recipient list; invalid entries are skipped.
     *
     * @param string|null $list
     * @return AddressInterface[]
     */
    private function addresses(?string $list): array
    {
        $addresses = [];
        foreach ($this->emailList->parse($list) as $email) {
            if ($this->emailValidator->isValid($email)) {
                $addresses[] = $this->addressFactory->create(['email' => $email]);
            }
        }

        return $addresses;
    }

    /**
     * Fixed reply-to, or the submitter's email field when it holds a valid address.
     *
     * @param SubmissionInterface $submission
     * @param FormInterface $form
     * @return AddressInterface|null
     */
    private function replyTo(SubmissionInterface $submission, FormInterface $form): ?AddressInterface
    {
        $mode = ReplyToMode::tryFrom($form->getEmailReplyToMode());
        $email = '';
        if ($mode === ReplyToMode::Fixed) {
            $email = (string) $form->getEmailReplyTo();
        } elseif ($mode === ReplyToMode::Field) {
            $value = $submission->getValue((string) $form->getEmailReplyToField());
            $email = is_string($value) ? $value : '';
        }

        return $email !== '' && $this->emailValidator->isValid($email)
            ? $this->addressFactory->create(['email' => $email])
            : null;
    }
}
