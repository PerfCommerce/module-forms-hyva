<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Integration\Block;

use Magento\Framework\App\Cache\StateInterface as CacheState;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\View\LayoutInterface;
use Magento\PageCache\Model\Cache\Type as FullPageCache;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PerfCommerce\Forms\Api\FormRepositoryInterface;
use PerfCommerce\Forms\Block\Form;
use PerfCommerce\Forms\Model\Cache\Type as FormsCacheType;
use PerfCommerce\Forms\Model\Form\RenderRegistry;
use PerfCommerce\Forms\Observer\CleanFormsCacheOnConfigChange;
use PerfCommerce\Forms\Test\Integration\FormTestData;
use PerfCommerce\Modal\Block\Modal;
use PerfCommerce\Modal\Model\Modal\RenderRegistry as ModalRenderRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The caching contract (CLAUDE.md §6, DECISIONS D11/D12): what a save, delete, create or configuration change cleans
 * in the block cache and the full page cache, the module cache type as the switch, and the cache key.
 */
#[CoversClass(Form::class)]
#[CoversClass(CleanFormsCacheOnConfigChange::class)]
#[AppArea('frontend')]
#[DbIsolation(true)]
class FormCacheTest extends TestCase
{
    /**
     * @var ObjectManager
     */
    private $objectManager;

    /**
     * @var array<string, bool>
     */
    private array $initialCacheState = [];

    /**
     * A new full page cache ID per test: the cache backend's tag index can still link a reused ID to old tags.
     *
     * @var string
     */
    private string $pageId = '';

    protected function setUp(): void
    {
        /** @var ObjectManager $objectManager */
        $objectManager = Bootstrap::getObjectManager();
        $this->objectManager = $objectManager;
        $this->pageId = uniqid('pc_forms_test_page_');
        $cacheState = $this->objectManager->get(CacheState::class);
        foreach (['block_html', 'full_page', FormsCacheType::TYPE_IDENTIFIER] as $type) {
            $this->initialCacheState[$type] = $cacheState->isEnabled($type);
            $cacheState->setEnabled($type, true);
        }
    }

    protected function tearDown(): void
    {
        $cacheState = $this->objectManager->get(CacheState::class);
        foreach ($this->initialCacheState as $type => $enabled) {
            $cacheState->setEnabled($type, $enabled);
        }
        $this->objectManager->get(FullPageCache::class)->remove($this->pageId);
        $this->objectManager->get(FullPageCache::class)->remove($this->pageId . '_other');
    }

    #[Test]
    public function savingAFormCleansItsBlockCacheAndPagesButNotOtherForms(): void
    {
        $saved = FormTestData::create('cache-saved', ['submit_label' => 'Version one']);
        FormTestData::create('cache-other');
        $block = $this->render('cache-saved');
        $other = $this->render('cache-other');
        self::assertTrue($this->isBlockCached($block), 'a rendered form is in the block cache');
        self::assertTrue($this->isBlockCached($other));
        $this->cachePageWith($block);
        $this->objectManager->get(FullPageCache::class)
            ->save('other', $this->pageId . '_other', $other->getIdentities());

        FormTestData::update($saved, ['submit_label' => 'Version two']);

        self::assertFalse($this->isBlockCached($block), 'saving the form cleans its block cache entry');
        self::assertFalse($this->isPageCached(), 'saving the form purges pages that show it');
        self::assertTrue($this->isBlockCached($other), 'other forms stay cached');
        self::assertNotFalse($this->objectManager->get(FullPageCache::class)->load($this->pageId . '_other'));
        self::assertStringContainsString('Version two', $this->renderHtml('cache-saved'));
    }

    #[Test]
    public function deletingAFormCleansItsBlockCacheAndPages(): void
    {
        $form = FormTestData::create('cache-deleted');
        $block = $this->render('cache-deleted');
        $this->cachePageWith($block);

        $this->objectManager->get(FormRepositoryInterface::class)->delete($form);

        self::assertFalse($this->isBlockCached($block));
        self::assertFalse($this->isPageCached());
    }

    #[Test]
    public function creatingAMissingFormPurgesPagesThatAskForIt(): void
    {
        $block = $this->render('cache-later');
        self::assertSame(['perfcommerce_form_cache-later'], $block->getIdentities());
        $this->cachePageWith($block);

        FormTestData::create('cache-later');

        self::assertFalse($this->isPageCached());
    }

    #[Test]
    public function savingTheConfigurationCleansEveryFormAndItsPages(): void
    {
        FormTestData::create('cache-config');
        $block = $this->render('cache-config');
        $this->cachePageWith($block);

        // The observer of admin_system_config_changed_section_perfcommerce_forms / …_recaptcha_frontend.
        $this->objectManager->get(CleanFormsCacheOnConfigChange::class)->execute(new Observer());

        self::assertFalse($this->isBlockCached($block), 'consent text and captcha markup are in the cached HTML');
        self::assertFalse($this->isPageCached());
    }

    #[Test]
    public function theModuleCacheTypeIsTheSwitch(): void
    {
        FormTestData::create('cache-switch');
        $block = $this->render('cache-switch');
        self::assertTrue($this->isBlockCached($block));

        $this->objectManager->get(TypeListInterface::class)->cleanType(FormsCacheType::TYPE_IDENTIFIER);
        self::assertFalse($this->isBlockCached($block), 'Refresh of the cache type cleans the entries');

        $this->objectManager->get(CacheState::class)->setEnabled(FormsCacheType::TYPE_IDENTIFIER, false);
        self::assertFalse($this->isBlockCached($this->render('cache-switch')), 'disabled: nothing is block-cached');
    }

    #[Test]
    public function onlyFormsWithACurrencyFieldVaryByCurrency(): void
    {
        FormTestData::create('cache-plain');
        FormTestData::create('cache-money', [
            'fields' => [['name' => 'budget', 'label' => 'Budget', 'type' => 'currency']],
        ]);

        self::assertArrayNotHasKey('currency', $this->render('cache-plain')->getCacheKeyInfo());
        self::assertArrayHasKey('currency', $this->render('cache-money')->getCacheKeyInfo());
        self::assertArrayNotHasKey('customer_group', $this->render('cache-money')->getCacheKeyInfo());
    }

    #[Test]
    public function aModalFormRegistersModalsPageJsAlsoWhenItsHtmlComesFromTheCache(): void
    {
        FormTestData::create('cache-modal', ['display_as_modal' => 1]);
        $first = $this->render('cache-modal');
        self::assertTrue($this->isBlockCached($first));

        $this->render('cache-modal');

        $modalJs = [];
        foreach ($this->objectManager->get(LayoutInterface::class)->getAllBlocks() as $block) {
            if ($block instanceof Modal) {
                $modalJs[] = array_keys((array) $block->getData('hyva_js_template_dependencies'));
            }
        }
        self::assertCount(2, $modalJs, 'the modal wrapper is rendered on both requests');
        self::assertContains(Modal::MODAL_JS, $modalJs[1], 'and registers its page JS on the cache hit');
    }

    /**
     * Render a form block by identifier, as on a new request.
     *
     * @param string $identifier
     * @return Form
     */
    private function render(string $identifier): Form
    {
        $this->objectManager->removeSharedInstance(RenderRegistry::class);
        $this->objectManager->removeSharedInstance(ModalRenderRegistry::class);
        /** @var Form $block */
        $block = $this->objectManager->get(LayoutInterface::class)
            ->createBlock(Form::class, '', ['data' => ['identifier' => $identifier]]);
        $block->toHtml();

        return $block;
    }

    /**
     * Rendered HTML of a form, as on a new request.
     *
     * @param string $identifier
     * @return string
     */
    private function renderHtml(string $identifier): string
    {
        $this->objectManager->removeSharedInstance(RenderRegistry::class);

        return $this->objectManager->get(LayoutInterface::class)
            ->createBlock(Form::class, '', ['data' => ['identifier' => $identifier]])
            ->toHtml();
    }

    /**
     * Whether the block's HTML is in the block cache.
     *
     * @param Form $block
     * @return bool
     */
    private function isBlockCached(Form $block): bool
    {
        return $this->objectManager->get(CacheInterface::class)->load($block->getCacheKey()) !== false;
    }

    /**
     * Store a full page cache entry tagged like a page that renders the block.
     *
     * @param Form $block
     * @return void
     */
    private function cachePageWith(Form $block): void
    {
        $this->objectManager->get(FullPageCache::class)->save('page html', $this->pageId, $block->getIdentities());
        self::assertTrue($this->isPageCached());
    }

    /**
     * Whether the test's full page cache entry exists.
     *
     * @return bool
     */
    private function isPageCached(): bool
    {
        return $this->objectManager->get(FullPageCache::class)->load($this->pageId) !== false;
    }
}
