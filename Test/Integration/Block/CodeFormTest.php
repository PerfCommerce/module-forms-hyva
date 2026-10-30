<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Integration\Block;

use Magento\Framework\App\Cache\StateInterface as CacheState;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PerfCommerce\Forms\Api\FormRepositoryInterface;
use PerfCommerce\Forms\Api\SubmissionRepositoryInterface;
use PerfCommerce\Forms\Block\Form;
use PerfCommerce\Forms\Model\Delivery\Dispatcher;
use PerfCommerce\Forms\Model\Delivery\Processor;
use PerfCommerce\Forms\Model\Form\CodeForm;
use PerfCommerce\Forms\Model\Form\CodeFormBuilder;
use PerfCommerce\Forms\Model\Form\CodeFormPool;
use PerfCommerce\Forms\Model\Form\FormLoader;
use PerfCommerce\Forms\Model\Form\FormResolver;
use PerfCommerce\Forms\Model\Form\RenderRegistry;
use PerfCommerce\Forms\Model\Submission\RequestContext;
use PerfCommerce\Forms\Model\Submission\SubmitService;
use PerfCommerce\Forms\ViewModel\Form as FormViewModel;
use PerfCommerce\Modal\Model\Modal\RenderRegistry as ModalRenderRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Forms declared in code (di.xml pool, "code-" identifiers): the same rendering, submit and delivery as stored forms.
 */
#[CoversClass(CodeFormPool::class)]
#[CoversClass(CodeFormBuilder::class)]
#[CoversClass(CodeForm::class)]
#[AppArea('frontend')]
#[DbIsolation(true)]
class CodeFormTest extends TestCase
{
    /**
     * Instances that hold the pool.
     */
    private const SHARED_CLASSES = [
        CodeFormPool::class, FormResolver::class, FormLoader::class, SubmitService::class, Processor::class,
        Dispatcher::class, RenderRegistry::class, ModalRenderRegistry::class,
    ];

    /**
     * @var ObjectManager
     */
    private $objectManager;

    protected function setUp(): void
    {
        /** @var ObjectManager $objectManager */
        $objectManager = Bootstrap::getObjectManager();
        $this->objectManager = $objectManager;
        $this->resetShared();
        // As di.xml passes them: strings, item names as keys.
        $pool = $this->objectManager->create(CodeFormPool::class, ['forms' => [
            'code-callback' => [
                'title' => 'Request a callback',
                'submit_label' => 'Call me',
                'show_newsletter' => 'true',
                'display_as_modal' => '0',
                'email_to' => 'team@example.com',
                'success_message' => '<p>We will call you.</p>',
                'fields' => [
                    'name' => ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => 'true'],
                    'phone' => ['name' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'required' => '1'],
                    'slot' => ['name' => 'slot', 'label' => 'Time', 'type' => 'radio', 'options' => [
                        'am' => ['label' => 'Morning', 'value' => 'am'],
                        'pm' => ['label' => 'Afternoon', 'value' => 'pm'],
                    ]],
                ],
            ],
            'code-drawer' => [
                'title' => 'Drawer form',
                'display_as_modal' => 'true',
                'modal_position' => 'right',
                'email_to' => 'team@example.com',
                'success_title' => 'Thanks',
                'fields' => [['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true]],
            ],
            'code-broken' => ['title' => '', 'colour' => 'red', 'fields' => []],
        ]]);
        $this->objectManager->addSharedInstance($pool, CodeFormPool::class);
    }

    protected function tearDown(): void
    {
        $this->resetShared();
    }

    #[Test]
    public function rendersThroughTheBlockAndViewModelWithoutBlockCache(): void
    {
        $cacheState = $this->objectManager->get(CacheState::class);
        $wasEnabled = [$cacheState->isEnabled('block_html'), $cacheState->isEnabled('perfcommerce_forms')];
        $cacheState->setEnabled('block_html', true);
        $cacheState->setEnabled('perfcommerce_forms', true);
        try {
            /** @var Form $block */
            $block = $this->objectManager->get(LayoutInterface::class)
                ->createBlock(Form::class, '', ['data' => ['identifier' => 'code-callback']]);
            $html = $block->toHtml();

            self::assertStringContainsString('data-pc-form="code-callback"', $html);
            self::assertStringContainsString('Call me', $html);
            self::assertStringContainsString('name="newsletter"', $html);
            self::assertStringContainsString('Afternoon', $html);
            self::assertSame(['perfcommerce_form'], $block->getIdentities(), 'only the generic tag');
            self::assertFalse(
                $this->objectManager->get(CacheInterface::class)->load($block->getCacheKey()),
                'nothing stored could clean a block cache entry'
            );
        } finally {
            $cacheState->setEnabled('block_html', $wasEnabled[0]);
            $cacheState->setEnabled('perfcommerce_forms', $wasEnabled[1]);
        }

        $drawer = $this->objectManager->get(FormViewModel::class)->render('code-drawer');
        self::assertStringContainsString('data-dialog-ref-name="pc-modal-code-pcform-code-drawer"', $drawer);
    }

    #[Test]
    #[Config('perfcommerce_forms/delivery/async', 0)]
    #[Config('perfcommerce_base/email/async', 1)]
    public function submitsAndDeliversLikeAStoredForm(): void
    {
        $service = $this->objectManager->get(SubmitService::class);

        $invalid = $service->submit(
            ['form' => 'code-callback', 'consent' => true, 'values' => ['name' => 'Jane', 'slot' => 'night']],
            $this->context()
        );
        $valid = $service->submit(
            ['form' => 'code-callback', 'consent' => true, 'values' => [
                'name' => 'Jane', 'phone' => '+49 30 1234567', 'slot' => 'pm',
            ]],
            $this->context()
        );

        self::assertSame(['phone', 'slot'], array_keys($invalid->errors));
        self::assertTrue($valid->isSuccess());
        self::assertSame('<p>We will call you.</p>', $valid->message);
        $submission = $this->objectManager->get(SubmissionRepositoryInterface::class)
            ->getById((int) $valid->submissionId);
        self::assertNull($submission->getFormId());
        self::assertSame('code-callback', $submission->getFormIdentifier());
        self::assertSame('delivered', $submission->getStatus(), 'the delivery found the form in the pool');
    }

    #[Test]
    public function anInvalidDeclarationListsEveryProblem(): void
    {
        try {
            $this->objectManager->get(CodeFormBuilder::class)->build('callback', ['title' => '', 'colour' => 'red']);
            self::fail('Expected an InvalidArgumentException.');
        } catch (\InvalidArgumentException $e) {
            foreach (['Unknown setting(s) "colour"', 'must start with "code-"', 'The title is required',
                         'Add at least one field.', 'at least one recipient'] as $expected) {
                self::assertStringContainsString($expected, $e->getMessage());
            }
        }
    }

    #[Test]
    public function codeFormsCanNotBeSaved(): void
    {
        $form = $this->objectManager->get(CodeFormPool::class)->get('code-callback');
        self::assertInstanceOf(CodeForm::class, $form);

        $this->expectException(CouldNotSaveException::class);
        $this->objectManager->get(FormRepositoryInterface::class)->save($form);
    }

    /**
     * @return RequestContext
     */
    private function context(): RequestContext
    {
        return new RequestContext(1, null, '10.7.' . random_int(0, 255) . '.' . random_int(1, 254), 'USD');
    }

    /**
     * @return void
     */
    private function resetShared(): void
    {
        foreach (self::SHARED_CLASSES as $class) {
            $this->objectManager->removeSharedInstance($class);
        }
    }
}
