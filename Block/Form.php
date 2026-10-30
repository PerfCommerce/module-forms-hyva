<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Block;

use Hyva\Theme\ViewModel\BlockJsDependencies;
use Magento\Cms\Model\Template\FilterProvider;
use Magento\Framework\App\Http\Context as HttpContext;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\View\Element\Template\Context;
use PerfCommerce\Base\Block\AbstractCachedBlock;
use PerfCommerce\Forms\Api\Data\FieldType;
use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Model\Cache\Type as CacheType;
use PerfCommerce\Forms\Model\Config;
use PerfCommerce\Forms\Model\Form as FormModel;
use PerfCommerce\Forms\Model\Form\CodeForm;
use PerfCommerce\Forms\Model\Form\Field;
use PerfCommerce\Forms\Model\Form\FormResolver;
use PerfCommerce\Forms\Model\Form\RenderRegistry;
use PerfCommerce\Forms\Model\Security\CaptchaVerifier;
use PerfCommerce\Forms\Model\Security\Honeypot;
use PerfCommerce\Modal\Block\Modal as ModalBlock;
use Psr\Log\LoggerInterface;

/**
 * Renders a form: by identifier (store-aware) or by ID ("form_id"), from layout XML, the widget, Page Builder and the
 * view model.
 *
 * The form HTML is block-cached (Base AbstractCachedBlock). "Display as modal" wraps it in a PerfCommerce Modal
 * declared in code, outside the cache, so Modal registers its page JS on every render (DECISIONS D11). The form's own
 * page JS is registered on every render too. A form renders once per page.
 */
class Form extends AbstractCachedBlock
{
    public const FORMS_JS = 'PerfCommerce_Forms::js/forms.phtml';
    public const MODAL_IDENTIFIER_PREFIX = 'code-pcform-';

    /**
     * @var string
     */
    protected $_template = 'PerfCommerce_Forms::form.phtml';

    /**
     * @var FormInterface|null
     */
    private ?FormInterface $form = null;

    /**
     * @var bool
     */
    private bool $formLoaded = false;

    /**
     * @param Context $context
     * @param HttpContext $httpContext
     * @param FormResolver $formResolver
     * @param RenderRegistry $renderRegistry
     * @param BlockJsDependencies $jsDependencies
     * @param CaptchaVerifier $captchaVerifier
     * @param Config $config
     * @param FilterProvider $filterProvider
     * @param Json $json
     * @param LoggerInterface $logger
     * @param mixed[] $data
     */
    public function __construct(
        Context $context,
        HttpContext $httpContext,
        private readonly FormResolver $formResolver,
        private readonly RenderRegistry $renderRegistry,
        private readonly BlockJsDependencies $jsDependencies,
        private readonly CaptchaVerifier $captchaVerifier,
        private readonly Config $config,
        private readonly FilterProvider $filterProvider,
        private readonly Json $json,
        private readonly LoggerInterface $logger,
        array $data = []
    ) {
        parent::__construct($context, $httpContext, $data);
    }

    /**
     * The active form for the current store view, or null.
     *
     * @return FormInterface|null
     */
    public function getForm(): ?FormInterface
    {
        if (!$this->formLoaded) {
            $this->form = $this->loadForm();
            $this->formLoaded = true;
        }

        return $this->form;
    }

    /**
     * Render once per page; register the page JS (also on block cache hits); wrap modal forms in a PerfCommerce modal.
     *
     * @return string
     */
    public function toHtml()
    {
        $form = $this->getForm();
        if ($form === null || !$this->renderRegistry->claim($form->getIdentifier())) {
            return '';
        }
        $this->jsDependencies->setBlockTemplateDependency($this, self::FORMS_JS);
        $html = parent::toHtml();
        if ($html === '' || !$form->isDisplayAsModal() || $this->getData('inline_only')) {
            return $html;
        }

        return $this->createModalBlock($form, $html)->toHtml();
    }

    /**
     * Modal wrapper of a form (PerfCommerce Modal declared in code, identifier "code-pcform-<identifier>").
     *
     * @param FormInterface $form
     * @param string $formHtml
     * @param bool $withTrigger Render the form's trigger button (not for ?pform=, which opens the modal itself)
     * @return ModalBlock
     */
    public function createModalBlock(FormInterface $form, string $formHtml, bool $withTrigger = true): ModalBlock
    {
        /** @var ModalBlock $modal */
        $modal = $this->getLayout()->createBlock(ModalBlock::class, '', ['data' => ['inline' => [
            'identifier' => $this->getModalIdentifier($form),
            'title' => $form->getTitle(),
            'position' => $form->getModalPosition(),
            'width' => $form->getModalWidth(),
            'trigger_label' => $withTrigger ? (string) $form->getModalTriggerLabel() : '',
            'html' => $formHtml,
        ]]]);

        return $modal;
    }

    /**
     * Identifier of the modal that shows a form.
     *
     * @param FormInterface $form
     * @return string
     */
    public function getModalIdentifier(FormInterface $form): string
    {
        return self::MODAL_IDENTIFIER_PREFIX . $form->getIdentifier();
    }

    /**
     * Prefix of the form's element IDs.
     *
     * @return string
     */
    public function getHtmlIdPrefix(): string
    {
        return 'pcf-' . $this->getForm()?->getIdentifier();
    }

    /**
     * Element ID of a field's input (or of its group).
     *
     * @param Field $field
     * @return string
     */
    public function getFieldHtmlId(Field $field): string
    {
        return $this->getHtmlIdPrefix() . '-' . $field->name;
    }

    /**
     * Markup of one field (form/field.phtml with $field assigned).
     *
     * @param Field $field
     * @return string
     */
    public function renderField(Field $field): string
    {
        $this->assign('field', $field);

        return $this->fetchView($this->getTemplateFile('PerfCommerce_Forms::form/field.phtml'));
    }

    /**
     * Submit endpoint of the store view.
     *
     * @return string
     */
    public function getSubmitUrl(): string
    {
        return $this->getUrl('pcforms/submit', ['_nosid' => true]);
    }

    /**
     * Label of the submit button.
     *
     * @return string
     */
    public function getSubmitLabel(): string
    {
        return $this->getForm()?->getSubmitLabel() ?? (string) __('Submit');
    }

    /**
     * Consent checkbox label (configuration HTML, CMS directives applied).
     *
     * @return string
     */
    public function getConsentHtml(): string
    {
        $text = $this->config->getConsentText($this->getCurrentStoreId());

        return $text === ''
            ? $this->escapeHtml(__('I agree that my details are stored and used to answer my request.'))
            : $this->filterHtml($text);
    }

    /**
     * Newsletter checkbox label (configuration HTML, CMS directives applied).
     *
     * @return string
     */
    public function getNewsletterHtml(): string
    {
        $text = $this->config->getNewsletterText($this->getCurrentStoreId());

        return $text === '' ? $this->escapeHtml(__('Subscribe to our newsletter.')) : $this->filterHtml($text);
    }

    /**
     * Whether the form is protected by reCAPTCHA v3.
     *
     * @return bool
     */
    public function isCaptchaEnabled(): bool
    {
        $form = $this->getForm();

        return $form !== null && $this->captchaVerifier->isEnabledFor($form, $this->getCurrentStoreId());
    }

    /**
     * The reCAPTCHA legal notice (the theme's Magento_ReCaptchaFrontendUi template, which reads its settings).
     *
     * @return string
     */
    public function getCaptchaLegalNoticeHtml(): string
    {
        /** @var \Magento\Framework\View\Element\Template $notice */
        $notice = $this->getLayout()->createBlock(\Magento\Framework\View\Element\Template::class, '', ['data' => [
            'template' => 'Magento_ReCaptchaFrontendUi::legal_notice.phtml',
        ]]);

        return $notice->toHtml();
    }

    /**
     * Name of the honeypot field (bots fill it, people don't see it).
     *
     * @return string
     */
    public function getHoneypotName(): string
    {
        return Honeypot::FIELD;
    }

    /**
     * Current store view ID (also rendered into the informational hidden store field).
     *
     * @return int
     */
    public function getCurrentStoreId(): int
    {
        return (int) $this->_storeManager->getStore()->getId();
    }

    /**
     * JSON configuration of the pcForm Alpine component.
     *
     * Endpoint, field rules for client-side validation (UX only), reCAPTCHA site key and translated messages.
     *
     * @return string
     */
    public function getComponentConfigJson(): string
    {
        $form = $this->getForm();
        if ($form === null) {
            return '{}';
        }
        $fields = [];
        foreach ($form->getFields() as $field) {
            $fields[] = [
                'name' => $field->name,
                'type' => $field->type,
                'required' => $field->required,
                'min' => $field->min,
                'max' => $field->max,
                'minLength' => $field->minLength,
                'maxLength' => $field->getFieldType()?->isText() ? $field->getEffectiveMaxLength() : null,
                'pattern' => $field->pattern,
                'format' => $field->format,
                'options' => $field->getFieldType()?->hasOptions() ? $field->getOptionValues() : null,
                'prefill' => $field->isPrefillable(),
            ];
        }
        $captcha = $this->isCaptchaEnabled();

        return (string) $this->json->serialize([
            'form' => $form->getIdentifier(),
            'url' => $this->getSubmitUrl(),
            'fields' => $fields,
            'newsletter' => $form->isShowNewsletter(),
            'captcha' => $captcha ? $this->captchaVerifier->getSiteKey($this->getCurrentStoreId()) : null,
            'captchaAction' => CaptchaVerifier::ACTION,
            'messages' => $this->getMessages(),
        ]);
    }

    /**
     * Messages of the client-side validation and submit (translated; "%1" is replaced in JS).
     *
     * @return array<string, string>
     */
    private function getMessages(): array
    {
        return [
            'required' => (string) __('This is a required field.'),
            'email' => (string) __('Please enter a valid email address.'),
            'phone' => (string) __('Please enter a valid phone number.'),
            'number' => (string) __('Please enter a valid number.'),
            'currency' => (string) __('Please enter an amount with at most 2 decimals.'),
            'date' => (string) __('Please enter a valid date.'),
            'min' => (string) __('Please enter a value of at least %1.'),
            'max' => (string) __('Please enter a value of at most %1.'),
            'minLength' => (string) __('Please enter at least %1 characters.'),
            'maxLength' => (string) __('Please enter at most %1 characters.'),
            'pattern' => (string) __('Please match the requested format.'),
            'option' => (string) __('Please select a valid option.'),
            'consent' => (string) __('Please accept to continue.'),
            'invalid' => (string) __('Please check the highlighted fields.'),
            'error' => (string) __('Sorry, your message could not be sent. Please try again later.'),
            'captcha' => (string) __('The spam protection could not be loaded. Please refresh the page and try again.'),
        ];
    }

    /**
     * Whether the form has a currency field (the block cache then varies by currency).
     *
     * @return bool
     */
    protected function isCacheVaryByCurrency(): bool
    {
        return (bool) $this->getForm()?->getFields()->hasType(FieldType::Currency);
    }

    /**
     * @inheritDoc
     */
    protected function getCacheTypeClass(): string
    {
        return CacheType::class;
    }

    /**
     * @inheritDoc
     */
    protected function getEntityCacheTag(): string
    {
        return FormModel::CACHE_TAG;
    }

    /**
     * @inheritDoc
     */
    protected function getCacheEntityId(): ?int
    {
        return $this->getForm()?->getFormId();
    }

    /**
     * Identities of the form plus the requested identifier's tag.
     *
     * The identifier tag makes creating a missing form purge the pages that ask for it.
     *
     * @return string[]
     */
    public function getIdentities()
    {
        $identifier = $this->getRequestedIdentifier();
        $tags = $identifier !== '' && !ctype_digit($identifier) ? [FormModel::CACHE_TAG . '_' . $identifier] : [];
        if ($this->getForm() instanceof CodeForm) {
            // Nothing stored to tag; the generic tag still purges the page after a configuration change.
            return [FormModel::CACHE_TAG];
        }

        return array_values(array_unique([...parent::getIdentities(), ...$tags]));
    }

    /**
     * The identifier tag and the generic tag of every form (configuration changes, DECISIONS D12).
     *
     * @return string[]
     */
    protected function getRelatedIdentities(): array
    {
        $form = $this->getForm();

        return $form === null ? [] : [FormModel::CACHE_TAG . '_' . $form->getIdentifier(), FormModel::CACHE_TAG];
    }

    /**
     * Apply CMS directives to configuration HTML for the store view; errors are logged and the text shown escaped.
     *
     * @param string $html
     * @return string
     */
    private function filterHtml(string $html): string
    {
        try {
            /** @var \Magento\Cms\Model\Template\Filter $filter */
            $filter = $this->filterProvider->getBlockFilter();

            return $filter->setStoreId($this->getCurrentStoreId())->filter($html);
        } catch (\Exception $e) {
            $this->logger->error('PerfCommerce_Forms: could not filter configuration text: ' . $e->getMessage());
            return $this->escapeHtml(strip_tags($html));
        }
    }

    /**
     * The identifier or ID the block asks for, lowercased.
     *
     * @return string
     */
    private function getRequestedIdentifier(): string
    {
        return strtolower(trim((string) ($this->getData('identifier') ?? '')));
    }

    /**
     * Look the form up by identifier, or by ID.
     *
     * @return FormInterface|null
     */
    private function loadForm(): ?FormInterface
    {
        $identifier = $this->getRequestedIdentifier();
        $formId = (int) $this->getData('form_id');

        return $this->formResolver->resolve(
            $identifier !== '' ? $identifier : $formId,
            $this->getCurrentStoreId()
        );
    }
}
