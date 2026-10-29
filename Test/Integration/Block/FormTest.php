<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Integration\Block;

use Magento\Cms\Model\Template\FilterProvider;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PerfCommerce\Forms\Block\Form;
use PerfCommerce\Forms\Model\Form\RenderRegistry;
use PerfCommerce\Forms\Test\Integration\FormTestData;
use PerfCommerce\Forms\ViewModel\Form as FormViewModel;
use PerfCommerce\Modal\Block\Modal;
use PerfCommerce\Modal\Model\Modal\RenderRegistry as ModalRenderRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Rendering through the block, the view model and the CMS widget directive; display as a PerfCommerce modal.
 */
#[CoversClass(Form::class)]
#[CoversClass(FormViewModel::class)]
#[AppArea('frontend')]
#[DbIsolation(true)]
class FormTest extends TestCase
{
    /**
     * @var ObjectManager
     */
    private $objectManager;

    protected function setUp(): void
    {
        /** @var ObjectManager $objectManager */
        $objectManager = Bootstrap::getObjectManager();
        $this->objectManager = $objectManager;
        // Fresh "rendered once per page" registries for every test.
        $this->objectManager->removeSharedInstance(RenderRegistry::class);
        $this->objectManager->removeSharedInstance(ModalRenderRegistry::class);
    }

    #[Test]
    public function rendersEveryFieldTypeTheFixedFieldsAndTheConfig(): void
    {
        $form = FormTestData::create('all-types', ['show_newsletter' => 1, 'fields' => [
            ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => true, 'max_length' => 80],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email'],
            ['name' => 'phone', 'label' => 'Phone', 'type' => 'tel'],
            ['name' => 'qty', 'label' => 'Qty', 'type' => 'number', 'min' => '1'],
            ['name' => 'budget', 'label' => 'Budget', 'type' => 'currency'],
            ['name' => 'note', 'label' => 'Note', 'type' => 'textarea'],
            ['name' => 'topic', 'label' => 'Topic', 'type' => 'select',
                'options' => [['label' => 'A', 'value' => 'a']]],
            ['name' => 'size', 'label' => 'Size', 'type' => 'radio', 'options' => [['label' => 'S', 'value' => 's']]],
            ['name' => 'agree', 'label' => 'Agree', 'type' => 'checkbox'],
            ['name' => 'tags', 'label' => 'Tags', 'type' => 'checkbox_group',
                'options' => [['label' => 'X', 'value' => 'x'], ['label' => 'Y', 'value' => 'y']],
                'default_value' => 'y'],
            ['name' => 'source', 'label' => '', 'type' => 'hidden', 'default_value' => 'landing'],
            ['name' => 'day', 'label' => 'Day', 'type' => 'date', 'max' => '2030-01-01'],
        ]]);
        $block = $this->createBlock(['identifier' => 'all-types']);
        $html = $block->toHtml();

        foreach ([
            'id="pcf-all-types-name"', 'type="text"', 'type="email"', 'type="tel"', 'type="number"', 'step="0.01"',
            '<textarea', '<select', 'type="radio"', 'name="agree"', 'name="tags[]"', 'value="landing"',
            'type="date"', 'max="2030-01-01"', 'name="consent"', 'name="newsletter"', 'name="store_id" value="1"',
            'name="pc_website"', 'x-data="pcForm"', 'x-defer="intersect"', 'privacy policy',
        ] as $expected) {
            // escapeHtmlAttr() encodes e.g. "[]" as entities; browsers decode them.
            self::assertStringContainsString($expected, html_entity_decode($html, ENT_QUOTES | ENT_HTML5));
        }
        self::assertMatchesRegularExpression('#value="y"\s+class="shrink-0"\s+checked#', $html);
        self::assertStringNotContainsString('form_key', $html, 'no form key in cached HTML');
        self::assertStringNotContainsString('g-recaptcha-response', $html, 'reCAPTCHA is not configured');

        $config = $this->configOf($html);
        self::assertSame('all-types', $config['form']);
        self::assertStringEndsWith('/pcforms/submit/', $config['url']);
        self::assertSame(80, $config['fields'][0]['maxLength']);
        self::assertSame(['a'], $config['fields'][6]['options']);
        self::assertNull($config['captcha']);
        self::assertSame(
            ['perfcommerce_form_' . $form->getFormId(), 'perfcommerce_form_all-types', 'perfcommerce_form'],
            $block->getIdentities()
        );
        self::assertSame(
            [Form::FORMS_JS],
            array_keys((array) $block->getData('hyva_js_template_dependencies'))
        );
    }

    #[Test]
    #[Config(
        'perfcommerce_forms/general/consent_text',
        'Consent with <a href="{{store url="privacy"}}">policy</a>',
        'store',
        'default'
    )]
    public function consentTextComesFromTheConfigurationWithDirectivesApplied(): void
    {
        FormTestData::create('consent');

        $html = $this->createBlock(['identifier' => 'consent'])->toHtml();

        self::assertMatchesRegularExpression('#Consent with <a href="http[^"]+/privacy/?">policy</a>#', $html);
    }

    #[Test]
    public function inactiveOrUnknownFormsRenderNothingButKeepTheIdentifierTag(): void
    {
        FormTestData::create('off', ['is_active' => 0]);

        foreach (['off', 'nope'] as $identifier) {
            $block = $this->createBlock(['identifier' => $identifier]);
            self::assertSame('', $block->toHtml());
            self::assertSame(['perfcommerce_form_' . $identifier], $block->getIdentities());
        }
        self::assertSame('', $this->createBlock([])->toHtml());
    }

    #[Test]
    public function aFormRendersOncePerPage(): void
    {
        $form = FormTestData::create('twice');

        self::assertNotSame('', $this->createBlock(['identifier' => 'twice'])->toHtml());
        self::assertSame('', $this->createBlock(['form_id' => $form->getFormId()])->toHtml());
    }

    #[Test]
    public function modalFormsRenderInAPerfCommerceModalWithItsTriggerAndPageJs(): void
    {
        FormTestData::create('callback', [
            'display_as_modal' => 1,
            'modal_position' => 'right',
            'modal_trigger_label' => 'Call me back',
        ]);
        $block = $this->createBlock(['identifier' => 'callback']);
        $html = $block->toHtml();

        self::assertStringContainsString('data-dialog-ref-name="pc-modal-code-pcform-callback"', $html);
        self::assertStringContainsString('Form callback', $html, 'the form title is the modal title');
        self::assertMatchesRegularExpression('#data-pc-modal="code-pcform-callback"[^>]*>\s*Call me back#', $html);
        self::assertStringContainsString('x-data="pcForm"', $html);
        self::assertStringContainsString('ms-auto', $html, 'right drawer');
        $modalBlocks = array_filter(
            $this->objectManager->get(LayoutInterface::class)->getAllBlocks(),
            static fn ($candidate): bool => $candidate instanceof Modal
        );
        $modalJs = [];
        foreach ($modalBlocks as $modalBlock) {
            $modalJs = [...$modalJs, ...array_keys((array) $modalBlock->getData('hyva_js_template_dependencies'))];
        }
        self::assertContains(Modal::MODAL_JS, $modalJs);

        $this->objectManager->removeSharedInstance(RenderRegistry::class);
        $inline = $this->createBlock(['identifier' => 'callback', 'inline_only' => true])->toHtml();
        self::assertStringNotContainsString('pc-modal-code-pcform-callback', $inline, 'inline_only skips the modal');
        self::assertStringContainsString('x-data="pcForm"', $inline);
    }

    #[Test]
    public function viewModelRendersByIdentifierOrIdAndGivesTriggerAttributes(): void
    {
        $form = FormTestData::create('vm');
        $viewModel = $this->objectManager->get(FormViewModel::class);

        self::assertStringContainsString('data-pc-form="vm"', $viewModel->render((int) $form->getFormId()));
        self::assertSame(
            'data-pc-modal="code-pcform-vm" aria-haspopup="dialog"',
            $viewModel->getTriggerAttributes(' VM ')
        );
    }

    #[Test]
    public function widgetDirectiveRendersTheForm(): void
    {
        $form = FormTestData::create('widget');
        $directive = '{{widget type="PerfCommerce\\Forms\\Block\\Widget\\Form" form_id="' . $form->getFormId() . '"}}';

        $html = $this->objectManager->get(FilterProvider::class)->getPageFilter()->filter($directive);

        self::assertStringContainsString('data-pc-form="widget"', $html);
    }

    #[Test]
    public function currencyFieldsShowTheCurrencySymbol(): void
    {
        FormTestData::create('money', ['fields' => [['name' => 'budget', 'label' => 'Budget', 'type' => 'currency']]]);

        $html = $this->createBlock(['identifier' => 'money'])->toHtml();

        self::assertMatchesRegularExpression('#form-input-addon[^>]*>\s*(€|\$)#u', $html);
    }

    /**
     * @param array<string,mixed> $data
     * @return Form
     */
    private function createBlock(array $data): Form
    {
        /** @var Form $block */
        $block = $this->objectManager->get(LayoutInterface::class)->createBlock(Form::class, '', ['data' => $data]);

        return $block;
    }

    /**
     * The pcForm component configuration in the HTML.
     *
     * @param string $html
     * @return array<string,mixed>
     */
    private function configOf(string $html): array
    {
        self::assertMatchesRegularExpression('#data-pc-form-config="([^"]+)"#', $html);
        preg_match('#data-pc-form-config="([^"]+)"#', $html, $matches);

        return json_decode(html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5), true);
    }
}
