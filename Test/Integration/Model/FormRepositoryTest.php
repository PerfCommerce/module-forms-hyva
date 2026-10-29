<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Integration\Model;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Test\Fixture\Store as StoreFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Api\FormRepositoryInterface;
use PerfCommerce\Forms\Model\FormRepository;
use PerfCommerce\Forms\Model\ResourceModel\Form as FormResource;
use PerfCommerce\Forms\Test\Integration\FormTestData;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Persistence of forms (fields as JSON, store views) and "identifier unique per store view".
 *
 * No DB isolation: the store fixture creates sales sequence tables (DDL), which fails inside the isolation
 * transaction. The fixture deletes its store afterwards and tearDown() deletes the forms.
 */
#[CoversClass(FormRepository::class)]
#[CoversClass(FormResource::class)]
#[DbIsolation(false)]
#[DataFixture(StoreFixture::class, as: 'store2')]
class FormRepositoryTest extends TestCase
{
    /**
     * @var FormRepositoryInterface
     */
    private $repository;

    /**
     * @var int[]
     */
    private array $created = [];

    protected function setUp(): void
    {
        $this->repository = Bootstrap::getObjectManager()->get(FormRepositoryInterface::class);
    }

    protected function tearDown(): void
    {
        foreach ($this->created as $formId) {
            try {
                $this->repository->deleteById($formId);
            } catch (NoSuchEntityException) {
                continue;
            }
        }
    }

    #[Test]
    public function savesAndLoadsAllSettingsFieldsAndStoreViews(): void
    {
        $form = $this->create(' Contact-Us ', [
            'store_ids' => [1, $this->store2()],
            'submit_label' => 'Send',
            'show_newsletter' => 1,
            'display_as_modal' => 1,
            'modal_position' => 'right',
            'modal_width' => 'lg',
            'email_reply_to_mode' => 'field',
            'email_reply_to_field' => 'email',
            'email_cc' => 'cc@example.com',
        ]);

        $loaded = Bootstrap::getObjectManager()->create(FormRepository::class)->getById((int) $form->getFormId());

        self::assertSame('contact-us', $loaded->getIdentifier());
        self::assertSame([1, $this->store2()], $loaded->getStoreIds());
        self::assertSame('Send', $loaded->getSubmitLabel());
        self::assertTrue($loaded->isShowNewsletter());
        self::assertTrue($loaded->isDisplayAsModal());
        self::assertSame('right', $loaded->getModalPosition());
        self::assertSame('email', $loaded->getEmailReplyToField());
        self::assertSame(['name', 'email', 'topic', 'message'], array_map(
            static fn ($field): string => $field->name,
            $loaded->getFields()->all()
        ));
        self::assertSame(['sales', 'support'], $loaded->getFields()->get('topic')?->getOptionValues());
        self::assertSame(500, $loaded->getFields()->get('message')?->maxLength);
        self::assertJson((string) $loaded->getData('fields'));
    }

    #[Test]
    public function reportsEveryValidationErrorAtOnce(): void
    {
        try {
            $this->create('1 bad', ['title' => '', 'email_to' => '', 'fields' => []]);
            self::fail('Expected an InputException.');
        } catch (InputException $e) {
            self::assertCount(4, $e->getErrors());
        }
    }

    #[Test]
    public function identifierIsUniquePerStoreViewAndTheStoreSpecificFormWins(): void
    {
        $all = $this->create('contact');
        $store = $this->create('contact', ['store_ids' => [$this->store2()], 'title' => 'Store 2 contact']);

        self::assertSame($all->getFormId(), $this->repository->getByIdentifier('contact', 1)->getFormId());
        self::assertSame(
            $store->getFormId(),
            $this->repository->getByIdentifier('CONTACT', $this->store2())->getFormId()
        );

        $this->expectException(CouldNotSaveException::class);
        $this->expectExceptionMessage('already exists in one of the selected store views');
        $this->create('contact', ['store_ids' => [0]]);
    }

    #[Test]
    public function inactiveFormsAreNotFoundByIdentifier(): void
    {
        $this->create('off', ['is_active' => 0]);

        $this->expectException(NoSuchEntityException::class);
        $this->repository->getByIdentifier('off', 1);
    }

    #[Test]
    public function getListFiltersByStoreView(): void
    {
        $this->create('in-store2', ['store_ids' => [$this->store2()]]);
        $this->create('everywhere');

        $criteria = Bootstrap::getObjectManager()->create(SearchCriteriaBuilder::class)
            ->addFilter('store_id', 1)
            ->create();
        $identifiers = array_map(
            static fn (FormInterface $form): string => $form->getIdentifier(),
            $this->repository->getList($criteria)->getItems()
        );

        self::assertContains('everywhere', $identifiers);
        self::assertNotContains('in-store2', $identifiers);
    }

    /**
     * Create a form and remember it for tearDown().
     *
     * @param string $identifier
     * @param array<string,mixed> $data
     * @return FormInterface
     */
    private function create(string $identifier, array $data = []): FormInterface
    {
        $form = FormTestData::create($identifier, $data);
        $this->created[] = (int) $form->getFormId();

        return $form;
    }

    /**
     * ID of the fixture store view.
     *
     * @return int
     */
    private function store2(): int
    {
        /** @var StoreInterface $store */
        $store = DataFixtureStorageManager::getStorage()->get('store2');

        return (int) $store->getId();
    }
}
