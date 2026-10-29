<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Integration;

use Magento\TestFramework\Helper\Bootstrap;
use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Api\Data\FormInterfaceFactory;
use PerfCommerce\Forms\Api\FormRepositoryInterface;
use PerfCommerce\Forms\Model\Form;

/**
 * Creates forms for integration tests through the repository.
 */
class FormTestData
{
    /**
     * Fields of the default test form: name (text), email, topic (select), message (textarea).
     *
     * @return array<int, array<string,mixed>>
     */
    public static function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => true, 'allow_prefill' => true],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true, 'allow_prefill' => true],
            ['name' => 'topic', 'label' => 'Topic', 'type' => 'select', 'options' => [
                ['label' => 'Sales', 'value' => 'sales'],
                ['label' => 'Support', 'value' => 'support'],
            ]],
            ['name' => 'message', 'label' => 'Message', 'type' => 'textarea', 'required' => true, 'max_length' => 500],
        ];
    }

    /**
     * Save an active email form for all store views, with the given overrides ("fields" as rows).
     *
     * @param string $identifier
     * @param array<string,mixed> $data
     * @return FormInterface
     */
    public static function create(string $identifier, array $data = []): FormInterface
    {
        $objectManager = Bootstrap::getObjectManager();
        /** @var Form $form */
        $form = $objectManager->get(FormInterfaceFactory::class)->create();
        $data = array_merge([
            'identifier' => $identifier,
            'title' => 'Form ' . $identifier,
            'is_active' => 1,
            'success_title' => 'Thank you!',
            'success_message' => '<p>We will be in touch.</p>',
            'email_to' => 'team@example.com',
            'store_ids' => [0],
            'fields' => self::fields(),
        ], $data);
        $form->addData($data);

        return $objectManager->get(FormRepositoryInterface::class)->save($form);
    }

    /**
     * Save changes to a form through the repository.
     *
     * @param FormInterface $form
     * @param array<string,mixed> $data
     * @return FormInterface
     */
    public static function update(FormInterface $form, array $data): FormInterface
    {
        /** @var Form $form */
        $form->addData($data);

        return Bootstrap::getObjectManager()->get(FormRepositoryInterface::class)->save($form);
    }
}
