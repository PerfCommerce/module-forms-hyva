<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Integration\Controller\Adminhtml\Form;

use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Message\MessageInterface;
use PerfCommerce\Forms\Controller\Adminhtml\Form\Save;
use PerfCommerce\Forms\Model\Form\Field;
use PerfCommerce\Forms\Test\Integration\FormTestData;

/**
 * Saving the form builder: field rows with nested options, settings that don't apply, validation feedback.
 *
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
class SaveTest extends FormControllerTestCase
{
    /**
     * @var string
     */
    protected $uri = 'backend/perfcommerce_forms/form/save';

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_POST;

    public function testNewFormIsSavedWithFieldsInDragOrderAndOptions(): void
    {
        $this->post([
            'identifier' => 'Quote',
            'back' => 'close',
            'fields' => [
                '5' => ['record_id' => '5', 'name' => 'size', 'label' => 'Size', 'type' => 'radio', 'position' => '2',
                    'options' => [
                        ['record_id' => '0', 'label' => 'Large', 'value' => 'l', 'position' => '1'],
                        ['record_id' => '1', 'label' => 'Small', 'value' => 's', 'position' => '0'],
                    ]],
                '2' => ['record_id' => '2', 'name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => '1',
                    'position' => '1'],
            ],
        ]);

        $this->assertRedirect($this->stringContains('perfcommerce_forms/form/index'));
        $this->assertSessionMessages($this->containsEqual('The form has been saved.'), MessageInterface::TYPE_SUCCESS);
        $form = $this->loadForm('quote');
        self::assertSame([0], $form->getStoreIds());
        self::assertSame(['email', 'size'], array_map(
            static fn (Field $field): string => $field->name,
            $form->getFields()->all()
        ));
        self::assertSame(['s', 'l'], $form->getFields()->get('size')?->getOptionValues());
        self::assertTrue($form->getFields()->get('email')?->required);
    }

    public function testSettingsThatDoNotApplyAreCleared(): void
    {
        $this->post([
            'identifier' => 'hub',
            'delivery_method' => 'hubspot',
            'hubspot_form_guid' => '1a2b3c4d-1234-5678-9abc-0123456789ab',
            'email_cc' => 'cc@example.com',
            'success_type' => 'redirect',
            'redirect_url' => '/thanks',
            'back' => 'continue',
        ]);

        $form = $this->loadForm('hub');
        $this->assertRedirect($this->stringContains('form/edit/form_id/' . $form->getFormId()));
        self::assertNull($form->getEmailTo());
        self::assertNull($form->getEmailCc());
        self::assertNull($form->getSuccessTitle());
        self::assertSame('/thanks', $form->getRedirectUrl());
    }

    public function testValidationErrorsAreShownAndThePostedValuesKept(): void
    {
        $this->post([
            'identifier' => '9 bad',
            'fields' => [['name' => 'Topic', 'label' => 'Topic', 'type' => 'select', 'position' => '0']],
        ]);

        $this->assertRedirect($this->stringContains('perfcommerce_forms/form/new'));
        $this->assertSessionMessages($this->countOf(2), MessageInterface::TYPE_ERROR);
        $persisted = $this->_objectManager->get(DataPersistorInterface::class)->get(Save::DATA_PERSISTOR_KEY);
        self::assertSame('9 bad', $persisted['identifier']);
    }

    public function testRemovingEveryFieldIsRejected(): void
    {
        $form = FormTestData::create('keep');
        // Dynamic rows post nothing for an empty list, only the flag.
        $this->post(['form_id' => (string) $form->getFormId(), 'identifier' => 'keep', 'fields' => null]);

        $this->assertSessionMessages($this->containsEqual('Add at least one field.'), MessageInterface::TYPE_ERROR);
        self::assertCount(4, $this->loadForm('keep')->getFields());
    }

    public function testDuplicateIdentifierInTheSameStoreViewIsRejected(): void
    {
        FormTestData::create('taken');
        $this->post(['identifier' => 'taken', 'store_ids' => ['0']]);

        $this->assertSessionMessages(
            $this->containsEqual(
                'A form with the identifier &quot;taken&quot; already exists in one of the selected store views.'
            ),
            MessageInterface::TYPE_ERROR
        );
    }

    /**
     * Post the form builder with valid defaults; keys given as null are not posted.
     *
     * @param array<string,mixed> $data
     * @return void
     */
    private function post(array $data): void
    {
        /** @var HttpRequest $request */
        $request = $this->getRequest();
        $request->setMethod(HttpRequest::METHOD_POST)->setPostValue(array_filter(array_merge([
            'title' => 'A form',
            'is_active' => '1',
            'success_type' => 'message',
            'success_title' => 'Thanks',
            'success_message' => '<p>Thanks!</p>',
            'modal_position' => 'center',
            'modal_width' => 'md',
            'delivery_method' => 'email',
            'email_sender' => 'general',
            'email_to' => 'team@example.com',
            'email_reply_to_mode' => 'none',
            'email_template' => 'perfcommerce_forms_email_template',
            'fields_posted' => '1',
            'fields' => [['name' => 'email', 'label' => 'Email', 'type' => 'email', 'position' => '0']],
        ], $data), static fn (mixed $value): bool => $value !== null));
        $this->dispatch($this->uri);
    }
}
