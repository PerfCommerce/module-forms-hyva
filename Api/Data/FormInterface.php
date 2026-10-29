<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Api\Data;

use PerfCommerce\Forms\Model\Form\FieldList;

/**
 * A form definition: settings, fields (stored as JSON), success behaviour, modal display and delivery.
 */
interface FormInterface
{
    public const FORM_ID = 'form_id';
    public const IDENTIFIER = 'identifier';
    public const TITLE = 'title';
    public const IS_ACTIVE = 'is_active';
    public const SUBMIT_LABEL = 'submit_label';
    public const CSS_CLASS = 'css_class';
    public const FIELDS = 'fields';
    public const SHOW_NEWSLETTER = 'show_newsletter';
    public const RECAPTCHA_ENABLED = 'recaptcha_enabled';
    public const SUCCESS_TYPE = 'success_type';
    public const SUCCESS_TITLE = 'success_title';
    public const SUCCESS_MESSAGE = 'success_message';
    public const REDIRECT_URL = 'redirect_url';
    public const DISPLAY_AS_MODAL = 'display_as_modal';
    public const MODAL_POSITION = 'modal_position';
    public const MODAL_WIDTH = 'modal_width';
    public const MODAL_TRIGGER_LABEL = 'modal_trigger_label';
    public const DELIVERY_METHOD = 'delivery_method';
    public const STORE_SUBMISSIONS = 'store_submissions';
    public const EMAIL_SENDER = 'email_sender';
    public const EMAIL_TO = 'email_to';
    public const EMAIL_REPLY_TO_MODE = 'email_reply_to_mode';
    public const EMAIL_REPLY_TO = 'email_reply_to';
    public const EMAIL_REPLY_TO_FIELD = 'email_reply_to_field';
    public const EMAIL_CC = 'email_cc';
    public const EMAIL_BCC = 'email_bcc';
    public const EMAIL_TEMPLATE = 'email_template';
    public const HUBSPOT_FORM_GUID = 'hubspot_form_guid';
    public const CREATED_AT = 'created_at';
    public const UPDATED_AT = 'updated_at';
    public const STORE_IDS = 'store_ids';

    public const DEFAULT_EMAIL_TEMPLATE = 'perfcommerce_forms_email_template';

    /**
     * Get the ID.
     *
     * @return int|null
     */
    public function getFormId(): ?int;

    /**
     * Set the ID.
     *
     * @param int $formId
     * @return $this
     */
    public function setFormId(int $formId): self;

    /**
     * Lowercase identifier, unique per store view.
     *
     * @return string
     */
    public function getIdentifier(): string;

    /**
     * Set the identifier.
     *
     * @param string $identifier
     * @return $this
     */
    public function setIdentifier(string $identifier): self;

    /**
     * Admin name and the heading of the modal when the form is displayed as one.
     *
     * @return string
     */
    public function getTitle(): string;

    /**
     * Set the title.
     *
     * @param string $title
     * @return $this
     */
    public function setTitle(string $title): self;

    /**
     * Whether the form is enabled.
     *
     * @return bool
     */
    public function isActive(): bool;

    /**
     * Enable or disable the form.
     *
     * @param bool $isActive
     * @return $this
     */
    public function setIsActive(bool $isActive): self;

    /**
     * Label of the submit button; null for the default ("Submit").
     *
     * @return string|null
     */
    public function getSubmitLabel(): ?string;

    /**
     * Set the submit label.
     *
     * @param string|null $label
     * @return $this
     */
    public function setSubmitLabel(?string $label): self;

    /**
     * Extra CSS classes on the form element.
     *
     * @return string|null
     */
    public function getCssClass(): ?string;

    /**
     * Set the CSS classes.
     *
     * @param string|null $cssClass
     * @return $this
     */
    public function setCssClass(?string $cssClass): self;

    /**
     * The configured fields, ordered by position.
     *
     * @return FieldList
     */
    public function getFields(): FieldList;

    /**
     * Replace the fields.
     *
     * @param FieldList $fields
     * @return $this
     */
    public function setFields(FieldList $fields): self;

    /**
     * Whether the optional newsletter checkbox is shown.
     *
     * @return bool
     */
    public function isShowNewsletter(): bool;

    /**
     * Show or hide the newsletter checkbox.
     *
     * @param bool $show
     * @return $this
     */
    public function setShowNewsletter(bool $show): self;

    /**
     * Whether reCAPTCHA protects this form (when it is enabled for PerfCommerce Forms in the reCAPTCHA settings).
     *
     * @return bool
     */
    public function isRecaptchaEnabled(): bool;

    /**
     * Turn reCAPTCHA on or off for this form.
     *
     * @param bool $enabled
     * @return $this
     */
    public function setRecaptchaEnabled(bool $enabled): self;

    /**
     * What happens after a successful submit (SuccessType value).
     *
     * @return string
     */
    public function getSuccessType(): string;

    /**
     * Set the success type.
     *
     * @param string $type
     * @return $this
     */
    public function setSuccessType(string $type): self;

    /**
     * Heading of the success panel.
     *
     * @return string|null
     */
    public function getSuccessTitle(): ?string;

    /**
     * Set the success heading.
     *
     * @param string|null $title
     * @return $this
     */
    public function setSuccessTitle(?string $title): self;

    /**
     * HTML of the success panel (WYSIWYG, CMS directives allowed).
     *
     * @return string|null
     */
    public function getSuccessMessage(): ?string;

    /**
     * Set the success message.
     *
     * @param string|null $message
     * @return $this
     */
    public function setSuccessMessage(?string $message): self;

    /**
     * Where to go after a successful submit (a store path or an http(s) URL), for the redirect success type.
     *
     * @return string|null
     */
    public function getRedirectUrl(): ?string;

    /**
     * Set the redirect URL.
     *
     * @param string|null $url
     * @return $this
     */
    public function setRedirectUrl(?string $url): self;

    /**
     * Whether the form renders inside a PerfCommerce modal.
     *
     * @return bool
     */
    public function isDisplayAsModal(): bool;

    /**
     * Display as a modal or inline.
     *
     * @param bool $displayAsModal
     * @return $this
     */
    public function setDisplayAsModal(bool $displayAsModal): self;

    /**
     * Modal position (PerfCommerce\Modal\Api\Data\Position value).
     *
     * @return string
     */
    public function getModalPosition(): string;

    /**
     * Set the modal position.
     *
     * @param string $position
     * @return $this
     */
    public function setModalPosition(string $position): self;

    /**
     * Modal width (PerfCommerce\Modal\Api\Data\Width value).
     *
     * @return string
     */
    public function getModalWidth(): string;

    /**
     * Set the modal width.
     *
     * @param string $width
     * @return $this
     */
    public function setModalWidth(string $width): self;

    /**
     * Label of the button that opens the modal; null = no button (open it with the trigger attributes or ?pform=).
     *
     * @return string|null
     */
    public function getModalTriggerLabel(): ?string;

    /**
     * Set the modal trigger label.
     *
     * @param string|null $label
     * @return $this
     */
    public function setModalTriggerLabel(?string $label): self;

    /**
     * Delivery method (DeliveryMethod value).
     *
     * @return string
     */
    public function getDeliveryMethod(): string;

    /**
     * Set the delivery method.
     *
     * @param string $method
     * @return $this
     */
    public function setDeliveryMethod(string $method): self;

    /**
     * Whether submissions are kept in Magento after a successful delivery.
     *
     * @return bool
     */
    public function isStoreSubmissions(): bool;

    /**
     * Keep or drop delivered submissions.
     *
     * @param bool $store
     * @return $this
     */
    public function setStoreSubmissions(bool $store): self;

    /**
     * Store email identity of the sender (general, sales, support, custom1, custom2).
     *
     * @return string
     */
    public function getEmailSender(): string;

    /**
     * Set the sender identity.
     *
     * @param string $identity
     * @return $this
     */
    public function setEmailSender(string $identity): self;

    /**
     * Recipients, separated by commas or new lines.
     *
     * @return string|null
     */
    public function getEmailTo(): ?string;

    /**
     * Set the recipients.
     *
     * @param string|null $emails
     * @return $this
     */
    public function setEmailTo(?string $emails): self;

    /**
     * Reply-to mode (ReplyToMode value).
     *
     * @return string
     */
    public function getEmailReplyToMode(): string;

    /**
     * Set the reply-to mode.
     *
     * @param string $mode
     * @return $this
     */
    public function setEmailReplyToMode(string $mode): self;

    /**
     * Fixed reply-to address.
     *
     * @return string|null
     */
    public function getEmailReplyTo(): ?string;

    /**
     * Set the fixed reply-to address.
     *
     * @param string|null $email
     * @return $this
     */
    public function setEmailReplyTo(?string $email): self;

    /**
     * Name of the email field whose value becomes the reply-to address.
     *
     * @return string|null
     */
    public function getEmailReplyToField(): ?string;

    /**
     * Set the reply-to field name.
     *
     * @param string|null $fieldName
     * @return $this
     */
    public function setEmailReplyToField(?string $fieldName): self;

    /**
     * CC recipients, separated by commas or new lines.
     *
     * @return string|null
     */
    public function getEmailCc(): ?string;

    /**
     * Set the CC recipients.
     *
     * @param string|null $emails
     * @return $this
     */
    public function setEmailCc(?string $emails): self;

    /**
     * BCC recipients, separated by commas or new lines.
     *
     * @return string|null
     */
    public function getEmailBcc(): ?string;

    /**
     * Set the BCC recipients.
     *
     * @param string|null $emails
     * @return $this
     */
    public function setEmailBcc(?string $emails): self;

    /**
     * Email template: an email_templates.xml ID or a numeric admin template ID.
     *
     * @return string
     */
    public function getEmailTemplate(): string;

    /**
     * Set the email template.
     *
     * @param string $template
     * @return $this
     */
    public function setEmailTemplate(string $template): self;

    /**
     * GUID of the HubSpot form that receives the submissions.
     *
     * @return string|null
     */
    public function getHubspotFormGuid(): ?string;

    /**
     * Set the HubSpot form GUID.
     *
     * @param string|null $guid
     * @return $this
     */
    public function setHubspotFormGuid(?string $guid): self;

    /**
     * Store view IDs; 0 = all store views.
     *
     * @return int[]
     */
    public function getStoreIds(): array;

    /**
     * Set the store view IDs.
     *
     * @param int[] $storeIds
     * @return $this
     */
    public function setStoreIds(array $storeIds): self;

    /**
     * Creation time (UTC).
     *
     * @return string|null
     */
    public function getCreatedAt(): ?string;

    /**
     * Last change (UTC).
     *
     * @return string|null
     */
    public function getUpdatedAt(): ?string;
}
