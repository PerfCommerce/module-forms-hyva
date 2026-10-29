<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model;

use PerfCommerce\Base\Model\AbstractCachedModel;
use PerfCommerce\Forms\Api\Data\DeliveryMethod;
use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Api\Data\ReplyToMode;
use PerfCommerce\Forms\Api\Data\SuccessType;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;
use PerfCommerce\Forms\Model\Form\FieldList;
use PerfCommerce\Forms\Model\Form\FieldListSerializer;
use PerfCommerce\Forms\Model\ResourceModel\Form as FormResource;
use PerfCommerce\Modal\Api\Data\Position;
use PerfCommerce\Modal\Api\Data\Width;

/**
 * Saving or deleting a form cleans only its own block cache entries and pages (Base AbstractCachedModel): its ID and
 * identifier tags, plus the old identifier after a rename.
 */
class Form extends AbstractCachedModel implements FormInterface
{
    public const CACHE_TAG = 'perfcommerce_form';

    /**
     * @var string
     */
    protected $_cacheTag = self::CACHE_TAG;

    /**
     * @var string
     */
    protected $_eventPrefix = 'perfcommerce_form';

    /**
     * @param Context $context
     * @param Registry $registry
     * @param FieldListSerializer $fieldListSerializer
     * @param AbstractResource|null $resource
     * @param AbstractDb|null $resourceCollection
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        private readonly FieldListSerializer $fieldListSerializer,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $resource, $resourceCollection, $data);
    }

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init(FormResource::class);
    }

    /**
     * ID tag, identifier tag (pages that render a form by identifier) and, after a rename, the old identifier's tag.
     *
     * @return string[]
     */
    public function getIdentities()
    {
        $tags = parent::getIdentities();
        foreach ([$this->getData(self::IDENTIFIER), $this->getOrigData(self::IDENTIFIER)] as $identifier) {
            if (is_string($identifier) && $identifier !== '') {
                $tags[] = self::CACHE_TAG . '_' . $identifier;
            }
        }

        return array_values(array_unique($tags));
    }

    /**
     * @inheritDoc
     */
    public function getFormId(): ?int
    {
        $id = $this->getData(self::FORM_ID);
        return $id === null ? null : (int) $id;
    }

    /**
     * @inheritDoc
     */
    public function setFormId(int $formId): FormInterface
    {
        return $this->setData(self::FORM_ID, $formId);
    }

    /**
     * @inheritDoc
     */
    public function getFields(): FieldList
    {
        $fields = $this->getData(self::FIELDS);

        return is_array($fields)
            ? $this->fieldListSerializer->fromArray($fields)
            : $this->fieldListSerializer->fromJson((string) $fields);
    }

    /**
     * @inheritDoc
     */
    public function setFields(FieldList $fields): FormInterface
    {
        return $this->setData(self::FIELDS, $this->fieldListSerializer->toJson($fields));
    }

    /**
     * @inheritDoc
     */
    public function getIdentifier(): string
    {
        return (string) $this->getData(self::IDENTIFIER);
    }

    /**
     * @inheritDoc
     */
    public function setIdentifier(string $identifier): FormInterface
    {
        return $this->setData(self::IDENTIFIER, $identifier);
    }

    /**
     * @inheritDoc
     */
    public function getTitle(): string
    {
        return (string) $this->getData(self::TITLE);
    }

    /**
     * @inheritDoc
     */
    public function setTitle(string $title): FormInterface
    {
        return $this->setData(self::TITLE, $title);
    }

    /**
     * @inheritDoc
     */
    public function getSubmitLabel(): ?string
    {
        return $this->nullableString(self::SUBMIT_LABEL);
    }

    /**
     * @inheritDoc
     */
    public function setSubmitLabel(?string $submitLabel): FormInterface
    {
        return $this->setData(self::SUBMIT_LABEL, $submitLabel);
    }

    /**
     * @inheritDoc
     */
    public function getCssClass(): ?string
    {
        return $this->nullableString(self::CSS_CLASS);
    }

    /**
     * @inheritDoc
     */
    public function setCssClass(?string $cssClass): FormInterface
    {
        return $this->setData(self::CSS_CLASS, $cssClass);
    }

    /**
     * @inheritDoc
     */
    public function getSuccessType(): string
    {
        return (string) ($this->getData(self::SUCCESS_TYPE) ?? SuccessType::Message->value);
    }

    /**
     * @inheritDoc
     */
    public function setSuccessType(string $successType): FormInterface
    {
        return $this->setData(self::SUCCESS_TYPE, $successType);
    }

    /**
     * @inheritDoc
     */
    public function getSuccessTitle(): ?string
    {
        return $this->nullableString(self::SUCCESS_TITLE);
    }

    /**
     * @inheritDoc
     */
    public function setSuccessTitle(?string $successTitle): FormInterface
    {
        return $this->setData(self::SUCCESS_TITLE, $successTitle);
    }

    /**
     * @inheritDoc
     */
    public function getSuccessMessage(): ?string
    {
        return $this->nullableString(self::SUCCESS_MESSAGE);
    }

    /**
     * @inheritDoc
     */
    public function setSuccessMessage(?string $successMessage): FormInterface
    {
        return $this->setData(self::SUCCESS_MESSAGE, $successMessage);
    }

    /**
     * @inheritDoc
     */
    public function getRedirectUrl(): ?string
    {
        return $this->nullableString(self::REDIRECT_URL);
    }

    /**
     * @inheritDoc
     */
    public function setRedirectUrl(?string $redirectUrl): FormInterface
    {
        return $this->setData(self::REDIRECT_URL, $redirectUrl);
    }

    /**
     * @inheritDoc
     */
    public function getModalPosition(): string
    {
        return (string) ($this->getData(self::MODAL_POSITION) ?? Position::Center->value);
    }

    /**
     * @inheritDoc
     */
    public function setModalPosition(string $modalPosition): FormInterface
    {
        return $this->setData(self::MODAL_POSITION, $modalPosition);
    }

    /**
     * @inheritDoc
     */
    public function getModalWidth(): string
    {
        return (string) ($this->getData(self::MODAL_WIDTH) ?? Width::Medium->value);
    }

    /**
     * @inheritDoc
     */
    public function setModalWidth(string $modalWidth): FormInterface
    {
        return $this->setData(self::MODAL_WIDTH, $modalWidth);
    }

    /**
     * @inheritDoc
     */
    public function getModalTriggerLabel(): ?string
    {
        return $this->nullableString(self::MODAL_TRIGGER_LABEL);
    }

    /**
     * @inheritDoc
     */
    public function setModalTriggerLabel(?string $modalTriggerLabel): FormInterface
    {
        return $this->setData(self::MODAL_TRIGGER_LABEL, $modalTriggerLabel);
    }

    /**
     * @inheritDoc
     */
    public function getDeliveryMethod(): string
    {
        return (string) ($this->getData(self::DELIVERY_METHOD) ?? DeliveryMethod::Email->value);
    }

    /**
     * @inheritDoc
     */
    public function setDeliveryMethod(string $deliveryMethod): FormInterface
    {
        return $this->setData(self::DELIVERY_METHOD, $deliveryMethod);
    }

    /**
     * @inheritDoc
     */
    public function getEmailSender(): string
    {
        return (string) ($this->getData(self::EMAIL_SENDER) ?? 'general');
    }

    /**
     * @inheritDoc
     */
    public function setEmailSender(string $emailSender): FormInterface
    {
        return $this->setData(self::EMAIL_SENDER, $emailSender);
    }

    /**
     * @inheritDoc
     */
    public function getEmailTo(): ?string
    {
        return $this->nullableString(self::EMAIL_TO);
    }

    /**
     * @inheritDoc
     */
    public function setEmailTo(?string $emailTo): FormInterface
    {
        return $this->setData(self::EMAIL_TO, $emailTo);
    }

    /**
     * @inheritDoc
     */
    public function getEmailReplyToMode(): string
    {
        return (string) ($this->getData(self::EMAIL_REPLY_TO_MODE) ?? ReplyToMode::None->value);
    }

    /**
     * @inheritDoc
     */
    public function setEmailReplyToMode(string $emailReplyToMode): FormInterface
    {
        return $this->setData(self::EMAIL_REPLY_TO_MODE, $emailReplyToMode);
    }

    /**
     * @inheritDoc
     */
    public function getEmailReplyTo(): ?string
    {
        return $this->nullableString(self::EMAIL_REPLY_TO);
    }

    /**
     * @inheritDoc
     */
    public function setEmailReplyTo(?string $emailReplyTo): FormInterface
    {
        return $this->setData(self::EMAIL_REPLY_TO, $emailReplyTo);
    }

    /**
     * @inheritDoc
     */
    public function getEmailReplyToField(): ?string
    {
        return $this->nullableString(self::EMAIL_REPLY_TO_FIELD);
    }

    /**
     * @inheritDoc
     */
    public function setEmailReplyToField(?string $emailReplyToField): FormInterface
    {
        return $this->setData(self::EMAIL_REPLY_TO_FIELD, $emailReplyToField);
    }

    /**
     * @inheritDoc
     */
    public function getEmailCc(): ?string
    {
        return $this->nullableString(self::EMAIL_CC);
    }

    /**
     * @inheritDoc
     */
    public function setEmailCc(?string $emailCc): FormInterface
    {
        return $this->setData(self::EMAIL_CC, $emailCc);
    }

    /**
     * @inheritDoc
     */
    public function getEmailBcc(): ?string
    {
        return $this->nullableString(self::EMAIL_BCC);
    }

    /**
     * @inheritDoc
     */
    public function setEmailBcc(?string $emailBcc): FormInterface
    {
        return $this->setData(self::EMAIL_BCC, $emailBcc);
    }

    /**
     * @inheritDoc
     */
    public function getEmailTemplate(): string
    {
        return (string) ($this->getData(self::EMAIL_TEMPLATE) ?? self::DEFAULT_EMAIL_TEMPLATE);
    }

    /**
     * @inheritDoc
     */
    public function setEmailTemplate(string $emailTemplate): FormInterface
    {
        return $this->setData(self::EMAIL_TEMPLATE, $emailTemplate);
    }

    /**
     * @inheritDoc
     */
    public function getHubspotFormGuid(): ?string
    {
        return $this->nullableString(self::HUBSPOT_FORM_GUID);
    }

    /**
     * @inheritDoc
     */
    public function setHubspotFormGuid(?string $hubspotFormGuid): FormInterface
    {
        return $this->setData(self::HUBSPOT_FORM_GUID, $hubspotFormGuid);
    }

    /**
     * @inheritDoc
     */
    public function isActive(): bool
    {
        return (bool) ($this->getData(self::IS_ACTIVE) ?? false);
    }

    /**
     * @inheritDoc
     */
    public function setIsActive(bool $isActive): FormInterface
    {
        return $this->setData(self::IS_ACTIVE, (int) $isActive);
    }

    /**
     * @inheritDoc
     */
    public function isShowNewsletter(): bool
    {
        return (bool) ($this->getData(self::SHOW_NEWSLETTER) ?? false);
    }

    /**
     * @inheritDoc
     */
    public function setShowNewsletter(bool $show): FormInterface
    {
        return $this->setData(self::SHOW_NEWSLETTER, (int) $show);
    }

    /**
     * @inheritDoc
     */
    public function isRecaptchaEnabled(): bool
    {
        return (bool) ($this->getData(self::RECAPTCHA_ENABLED) ?? true);
    }

    /**
     * @inheritDoc
     */
    public function setRecaptchaEnabled(bool $enabled): FormInterface
    {
        return $this->setData(self::RECAPTCHA_ENABLED, (int) $enabled);
    }

    /**
     * @inheritDoc
     */
    public function isDisplayAsModal(): bool
    {
        return (bool) ($this->getData(self::DISPLAY_AS_MODAL) ?? false);
    }

    /**
     * @inheritDoc
     */
    public function setDisplayAsModal(bool $displayAsModal): FormInterface
    {
        return $this->setData(self::DISPLAY_AS_MODAL, (int) $displayAsModal);
    }

    /**
     * @inheritDoc
     */
    public function isStoreSubmissions(): bool
    {
        return (bool) ($this->getData(self::STORE_SUBMISSIONS) ?? true);
    }

    /**
     * @inheritDoc
     */
    public function setStoreSubmissions(bool $store): FormInterface
    {
        return $this->setData(self::STORE_SUBMISSIONS, (int) $store);
    }

    /**
     * @inheritDoc
     */
    public function getStoreIds(): array
    {
        return array_map('intval', (array) $this->getData(self::STORE_IDS));
    }

    /**
     * @inheritDoc
     */
    public function setStoreIds(array $storeIds): FormInterface
    {
        return $this->setData(self::STORE_IDS, $storeIds);
    }

    /**
     * @inheritDoc
     */
    public function getCreatedAt(): ?string
    {
        return $this->nullableString(self::CREATED_AT);
    }

    /**
     * @inheritDoc
     */
    public function getUpdatedAt(): ?string
    {
        return $this->nullableString(self::UPDATED_AT);
    }

    /**
     * Stored value as a string; null and '' become null.
     *
     * @param string $key
     * @return string|null
     */
    private function nullableString(string $key): ?string
    {
        $value = $this->getData($key);
        return $value === null || $value === '' ? null : (string) $value;
    }
}
