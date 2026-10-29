<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Form;

use Magento\Framework\Phrase;
use Magento\Framework\Validator\EmailAddress;
use PerfCommerce\Base\Api\Data\SenderIdentity;
use PerfCommerce\Forms\Api\Data\DeliveryMethod;
use PerfCommerce\Forms\Api\Data\FieldType;
use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Api\Data\ReplyToMode;
use PerfCommerce\Forms\Api\Data\SuccessType;
use PerfCommerce\Modal\Api\Data\Position;
use PerfCommerce\Modal\Api\Data\Width;

/**
 * Validates a whole form definition. Every problem is reported at once.
 */
class Validator
{
    public const IDENTIFIER_PATTERN = '/^[a-z][a-z0-9_-]{0,127}$/';
    public const CODE_PREFIX = 'code-';
    public const HUBSPOT_GUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    /**
     * Quotes, angle brackets and control characters could break out of the class attribute.
     */
    private const CSS_CLASS_PATTERN = '/^[^"\'<>\x00-\x1F\x7F]*$/';

    /**
     * @param FieldValidator $fieldValidator
     * @param EmailAddress $emailValidator
     * @param EmailList $emailList
     */
    public function __construct(
        private readonly FieldValidator $fieldValidator,
        private readonly EmailAddress $emailValidator,
        private readonly EmailList $emailList
    ) {
    }

    /**
     * All problems found; empty when the form is valid.
     *
     * @param FormInterface $form
     * @param bool $declaredInCode Forms declared in code must use the "code-" prefix; stored forms must not
     * @return Phrase[]
     */
    public function validate(FormInterface $form, bool $declaredInCode = false): array
    {
        $errors = [];
        $identifier = $form->getIdentifier();
        $hasCodePrefix = str_starts_with($identifier, self::CODE_PREFIX);
        if ($declaredInCode && !$hasCodePrefix) {
            $errors[] = __('The identifier of a form declared in code must start with "%1".', self::CODE_PREFIX);
        } elseif (!$declaredInCode && $hasCodePrefix) {
            $errors[] = __(
                'Identifiers starting with "%1" are reserved for forms declared in code.',
                self::CODE_PREFIX
            );
        }
        if (!preg_match(self::IDENTIFIER_PATTERN, $identifier)) {
            $errors[] = __(
                'The identifier must start with a letter and contain only lowercase letters, digits, "-" and "_" '
                . '(at most 128 characters).'
            );
        }
        $title = trim($form->getTitle());
        if ($title === '' || mb_strlen($title) > 255) {
            $errors[] = __('The title is required and can have at most 255 characters.');
        }
        foreach ([$form->getSubmitLabel(), $form->getSuccessTitle(), $form->getModalTriggerLabel()] as $text) {
            if (mb_strlen((string) $text) > 255) {
                $errors[] = __('Labels and titles can have at most 255 characters.');
                break;
            }
        }
        $cssClass = (string) $form->getCssClass();
        if (mb_strlen($cssClass) > 255 || !preg_match(self::CSS_CLASS_PATTERN, $cssClass)) {
            $errors[] = __('The CSS classes can have at most 255 characters and no quotes or angle brackets.');
        }
        foreach ($form->getStoreIds() as $storeId) {
            if ($storeId < 0) {
                $errors[] = __('Store view IDs must not be negative.');
                break;
            }
        }

        return [
            ...$errors,
            ...$this->fieldValidator->validate($form->getFields()),
            ...$this->validateSuccess($form),
            ...$this->validateModal($form),
            ...$this->validateDelivery($form),
        ];
    }

    /**
     * A message needs text; a redirect needs a store path or an http(s) URL.
     *
     * @param FormInterface $form
     * @return Phrase[]
     */
    private function validateSuccess(FormInterface $form): array
    {
        $type = SuccessType::tryFrom($form->getSuccessType());
        if ($type === null) {
            return [__('"%1" is not a valid success type.', $form->getSuccessType())];
        }
        if ($type === SuccessType::Message && trim((string) $form->getSuccessMessage()) === ''
            && trim((string) $form->getSuccessTitle()) === '') {
            return [__('Enter a success title or message.')];
        }
        if ($type === SuccessType::Redirect && !$this->isValidRedirect((string) $form->getRedirectUrl())) {
            return [__('The redirect URL must be a store path starting with "/" or an http(s) URL.')];
        }

        return [];
    }

    /**
     * Position and width are PerfCommerce Modal values.
     *
     * @param FormInterface $form
     * @return Phrase[]
     */
    private function validateModal(FormInterface $form): array
    {
        $errors = [];
        if (Position::tryFrom($form->getModalPosition()) === null) {
            $errors[] = __('"%1" is not a valid modal position.', $form->getModalPosition());
        }
        if (Width::tryFrom($form->getModalWidth()) === null) {
            $errors[] = __('"%1" is not a valid modal width.', $form->getModalWidth());
        }

        return $errors;
    }

    /**
     * Email: sender identity, at least one valid recipient, valid cc/bcc, a usable reply-to; HubSpot: a form GUID.
     *
     * @param FormInterface $form
     * @return Phrase[]
     */
    private function validateDelivery(FormInterface $form): array
    {
        $method = DeliveryMethod::tryFrom($form->getDeliveryMethod());
        if ($method === null) {
            return [__('"%1" is not a valid delivery method.', $form->getDeliveryMethod())];
        }
        if ($method === DeliveryMethod::HubSpot) {
            return preg_match(self::HUBSPOT_GUID_PATTERN, (string) $form->getHubspotFormGuid())
                ? []
                : [__('Enter the GUID of the HubSpot form (e.g. 1a2b3c4d-1234-5678-9abc-0123456789ab).')];
        }

        $errors = [];
        if (SenderIdentity::tryFrom($form->getEmailSender()) === null) {
            $errors[] = __('"%1" is not a valid sender.', $form->getEmailSender());
        }
        if ($this->emailList->parse($form->getEmailTo()) === []) {
            $errors[] = __('Enter at least one recipient email address.');
        }
        foreach ([
            'Send To' => $form->getEmailTo(),
            'CC' => $form->getEmailCc(),
            'BCC' => $form->getEmailBcc(),
        ] as $label => $list) {
            foreach ($this->emailList->parse($list) as $email) {
                if (!$this->emailValidator->isValid($email)) {
                    $errors[] = __('%1: "%2" is not a valid email address.', $label, $email);
                }
            }
        }
        if (trim($form->getEmailTemplate()) === '') {
            $errors[] = __('Choose an email template.');
        }

        return [...$errors, ...$this->validateReplyTo($form)];
    }

    /**
     * A fixed reply-to must be a valid address; a field reply-to must name one of the form's email fields.
     *
     * @param FormInterface $form
     * @return Phrase[]
     */
    private function validateReplyTo(FormInterface $form): array
    {
        $mode = ReplyToMode::tryFrom($form->getEmailReplyToMode());
        if ($mode === null) {
            return [__('"%1" is not a valid reply-to option.', $form->getEmailReplyToMode())];
        }
        if ($mode === ReplyToMode::Fixed && !$this->emailValidator->isValid((string) $form->getEmailReplyTo())) {
            return [__('Enter a valid reply-to email address.')];
        }
        if ($mode === ReplyToMode::Field) {
            $field = $form->getFields()->get((string) $form->getEmailReplyToField());
            if ($field === null || $field->getFieldType() !== FieldType::Email) {
                return [__('Choose one of the form\'s email fields as the reply-to address.')];
            }
        }

        return [];
    }

    /**
     * A store path ("/thanks") or an absolute http(s) URL; no protocol-relative URLs or other schemes.
     *
     * @param string $url
     * @return bool
     */
    private function isValidRedirect(string $url): bool
    {
        if ($url === '' || mb_strlen($url) > 2048 || preg_match('/[\s\x00-\x1F\x7F"<>]/', $url)) {
            return false;
        }
        if (str_starts_with($url, '/')) {
            return !str_starts_with($url, '//') && !str_starts_with($url, '/\\');
        }

        return (bool) preg_match('#^https?://[^/?\#@\\\\]+(?:[/?\#]|$)#i', $url);
    }
}
