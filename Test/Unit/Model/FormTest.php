<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Unit\Model;

use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use PerfCommerce\Forms\Model\Form;
use PerfCommerce\Forms\Model\Form\Field;
use PerfCommerce\Forms\Model\Form\FieldList;
use PerfCommerce\Forms\Model\Form\FieldListSerializer;
use PerfCommerce\Forms\Model\ResourceModel\Form as FormResource;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Form::class)]
// Magento's unit ObjectManager helper creates mocks for the model's context dependencies.
#[AllowMockObjectsWithoutExpectations]
class FormTest extends TestCase
{
    #[Test]
    public function identitiesCoverIdAndIdentifierAndTheOldIdentifierAfterARename(): void
    {
        $form = $this->createForm();
        $form->setData(['form_id' => 4, 'identifier' => 'old']);
        $form->setOrigData();
        $form->setIdentifier('new');

        self::assertSame(
            ['perfcommerce_form_4', 'perfcommerce_form_new', 'perfcommerce_form_old'],
            $form->getIdentities()
        );
    }

    #[Test]
    public function newFormHasDefaults(): void
    {
        $form = $this->createForm();

        self::assertSame([], $form->getIdentities());
        self::assertNull($form->getFormId());
        self::assertSame('message', $form->getSuccessType());
        self::assertSame('center', $form->getModalPosition());
        self::assertSame('md', $form->getModalWidth());
        self::assertSame('email', $form->getDeliveryMethod());
        self::assertSame('general', $form->getEmailSender());
        self::assertSame('none', $form->getEmailReplyToMode());
        self::assertSame('perfcommerce_forms_email_template', $form->getEmailTemplate());
        self::assertTrue($form->isRecaptchaEnabled());
        self::assertTrue($form->isStoreSubmissions());
        self::assertFalse($form->isShowNewsletter());
        self::assertFalse($form->isDisplayAsModal());
        self::assertCount(0, $form->getFields());
    }

    #[Test]
    public function fieldsAreStoredAsJsonAndReadBack(): void
    {
        $form = $this->createForm();
        $form->setFields(new FieldList([new Field('email', 'Email', 'email', true)]));

        self::assertIsString($form->getData('fields'));
        self::assertSame('email', $form->getFields()->get('email')?->type);
        self::assertTrue($form->getFields()->get('email')->required);
    }

    #[Test]
    public function emptyStringsReadAsNull(): void
    {
        $form = $this->createForm();
        $form->setData(['css_class' => '', 'email_cc' => '', 'store_ids' => ['0', '2'], 'show_newsletter' => '1']);

        self::assertNull($form->getCssClass());
        self::assertNull($form->getEmailCc());
        self::assertSame([0, 2], $form->getStoreIds());
        self::assertTrue($form->isShowNewsletter());
    }

    /**
     * @return Form
     */
    private function createForm(): Form
    {
        // _init() takes the ID field name from the resource model, as in production.
        $resource = $this->createConfiguredStub(FormResource::class, ['getIdFieldName' => 'form_id']);

        return (new ObjectManager($this))->getObject(Form::class, [
            'resource' => $resource,
            'fieldListSerializer' => new FieldListSerializer(),
        ]);
    }
}
