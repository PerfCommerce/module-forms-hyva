<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Controller\Adminhtml\Form;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use PerfCommerce\Forms\Api\Data\DeliveryMethod;
use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Api\Data\FormInterfaceFactory;
use PerfCommerce\Forms\Api\Data\ReplyToMode;
use PerfCommerce\Forms\Api\Data\SuccessType;
use PerfCommerce\Forms\Api\FormRepositoryInterface;
use PerfCommerce\Forms\Ui\DataProvider\Form\FormFormData;

/**
 * Save the form builder.
 */
class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'PerfCommerce_Forms::forms';
    public const DATA_PERSISTOR_KEY = 'perfcommerce_forms_form';

    private const STRING_FIELDS = [
        FormInterface::IDENTIFIER, FormInterface::TITLE, FormInterface::SUCCESS_TYPE, FormInterface::MODAL_POSITION,
        FormInterface::MODAL_WIDTH, FormInterface::DELIVERY_METHOD, FormInterface::EMAIL_SENDER,
        FormInterface::EMAIL_REPLY_TO_MODE, FormInterface::EMAIL_TEMPLATE,
    ];
    private const NULLABLE_STRING_FIELDS = [
        FormInterface::SUBMIT_LABEL, FormInterface::CSS_CLASS, FormInterface::SUCCESS_TITLE,
        FormInterface::REDIRECT_URL, FormInterface::MODAL_TRIGGER_LABEL, FormInterface::EMAIL_TO,
        FormInterface::EMAIL_REPLY_TO, FormInterface::EMAIL_REPLY_TO_FIELD, FormInterface::EMAIL_CC,
        FormInterface::EMAIL_BCC, FormInterface::HUBSPOT_FORM_GUID,
    ];
    private const BOOL_FIELDS = [
        FormInterface::IS_ACTIVE, FormInterface::SHOW_NEWSLETTER, FormInterface::RECAPTCHA_ENABLED,
        FormInterface::DISPLAY_AS_MODAL, FormInterface::STORE_SUBMISSIONS,
    ];

    /**
     * @param Context $context
     * @param FormRepositoryInterface $formRepository
     * @param FormInterfaceFactory $formFactory
     * @param DataPersistorInterface $dataPersistor
     * @param FormFormData $formData
     */
    public function __construct(
        Context $context,
        private readonly FormRepositoryInterface $formRepository,
        private readonly FormInterfaceFactory $formFactory,
        private readonly DataPersistorInterface $dataPersistor,
        private readonly FormFormData $formData
    ) {
        parent::__construct($context);
    }

    /**
     * Validate and save; on errors go back to the form with the posted values.
     *
     * @return Redirect
     */
    public function execute(): Redirect
    {
        $redirect = $this->resultRedirectFactory->create();
        /** @var \Magento\Framework\App\Request\Http $request */
        $request = $this->getRequest();
        $post = (array) $request->getPostValue();
        if (!$post) {
            return $redirect->setPath('*/*/');
        }
        $formId = (int) ($post[FormInterface::FORM_ID] ?? 0);

        try {
            $form = $formId ? $this->formRepository->getById($formId) : $this->formFactory->create();
            $this->assign($form, $post, $formId === 0);
            $this->formRepository->save($form);
            $this->messageManager->addSuccessMessage(__('The form has been saved.'));
            $this->dataPersistor->clear(self::DATA_PERSISTOR_KEY);

            return ($post['back'] ?? 'close') === 'continue'
                ? $redirect->setPath('*/*/edit', ['form_id' => $form->getFormId()])
                : $redirect->setPath('*/*/');
        } catch (NoSuchEntityException $e) {
            $this->messageManager->addErrorMessage(__('This form no longer exists.'));
            return $redirect->setPath('*/*/');
        } catch (InputException $e) {
            foreach ($e->getErrors() ?: [$e] as $error) {
                $this->messageManager->addErrorMessage($error->getMessage());
            }
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }

        $this->dataPersistor->set(self::DATA_PERSISTOR_KEY, $post);

        return $formId
            ? $redirect->setPath('*/*/edit', ['form_id' => $formId])
            : $redirect->setPath('*/*/new');
    }

    /**
     * Copy the posted values onto the form. Values that aren't posted keep their stored value.
     *
     * @param FormInterface $form
     * @param array<string,mixed> $post
     * @param bool $isNew
     * @return void
     */
    private function assign(FormInterface $form, array $post, bool $isNew): void
    {
        $data = [];
        foreach (self::STRING_FIELDS as $field) {
            if (array_key_exists($field, $post)) {
                $data[$field] = trim((string) $post[$field]);
            }
        }
        foreach (self::NULLABLE_STRING_FIELDS as $field) {
            if (array_key_exists($field, $post)) {
                $value = trim((string) $post[$field]);
                $data[$field] = $value === '' ? null : $value;
            }
        }
        foreach (self::BOOL_FIELDS as $field) {
            if (array_key_exists($field, $post)) {
                $data[$field] = (int) (bool) $post[$field];
            }
        }
        if (array_key_exists(FormInterface::SUCCESS_MESSAGE, $post)) {
            $value = (string) $post[FormInterface::SUCCESS_MESSAGE];
            $data[FormInterface::SUCCESS_MESSAGE] = trim($value) === '' ? null : $value;
        }
        if (array_key_exists(FormInterface::STORE_IDS, $post)) {
            $data[FormInterface::STORE_IDS] = array_map('intval', (array) $post[FormInterface::STORE_IDS]);
        } elseif ($isNew) {
            // Single-store mode hides the store field: a new form is for all store views.
            $data[FormInterface::STORE_IDS] = [0];
        }

        /** @var \Magento\Framework\Model\AbstractModel $form */
        $form->addData($data);

        // Dynamic rows post nothing for an empty list; the flag tells "all fields removed" from "not posted".
        if (!empty($post[FormFormData::FIELDS_POSTED]) || isset($post[FormFormData::FIELDS])) {
            $rows = is_array($post[FormFormData::FIELDS] ?? null) ? $post[FormFormData::FIELDS] : [];
            /** @var FormInterface $form */
            $form->setFields($this->formData->toFieldList($rows));
        }
        $this->clearUnused($form);
    }

    /**
     * Drop settings that don't apply to the chosen options, so stale values aren't validated or stored.
     *
     * @param FormInterface $form
     * @return void
     */
    private function clearUnused(FormInterface $form): void
    {
        if ($form->getSuccessType() === SuccessType::Redirect->value) {
            $form->setSuccessTitle(null)->setSuccessMessage(null);
        } else {
            $form->setRedirectUrl(null);
        }
        if ($form->getDeliveryMethod() === DeliveryMethod::HubSpot->value) {
            $form->setEmailTo(null)->setEmailCc(null)->setEmailBcc(null)->setEmailReplyTo(null)
                ->setEmailReplyToField(null)->setEmailReplyToMode(ReplyToMode::None->value);
        } else {
            $form->setHubspotFormGuid(null);
        }
        if ($form->getEmailReplyToMode() !== ReplyToMode::Fixed->value) {
            $form->setEmailReplyTo(null);
        }
        if ($form->getEmailReplyToMode() !== ReplyToMode::Field->value) {
            $form->setEmailReplyToField(null);
        }
    }
}
