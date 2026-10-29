<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Integration\Controller\Adminhtml\Form;

use Magento\Framework\Message\MessageInterface;
use PerfCommerce\Forms\Test\Integration\FormTestData;

/**
 * The form builder: new forms start with starter fields, stored forms show their field rows (ACL tests inherited).
 *
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
class EditTest extends FormControllerTestCase
{
    /**
     * @var string
     */
    protected $uri = 'backend/perfcommerce_forms/form/new';

    public function testNewFormStartsWithNameEmailAndMessageFields(): void
    {
        $this->dispatch($this->uri);
        $body = $this->body();

        self::assertStringContainsString('perfcommerce_forms_form_form', $body);
        self::assertStringContainsString('"name":"message"', $body);
        self::assertStringContainsString('PerfCommerce_Forms\/js\/form\/components\/field-record', $body);
        self::assertStringContainsString('"typeLabels"', $body);
    }

    public function testStoredFormShowsItsFieldRowsWithOptions(): void
    {
        $form = FormTestData::create('edit-me');
        $this->dispatch('backend/perfcommerce_forms/form/edit/form_id/' . $form->getFormId());
        $body = $this->body();

        self::assertStringContainsString('"identifier":"edit-me"', $body);
        self::assertStringContainsString('"value":"support"', $body);
        self::assertStringContainsString('"name":"topic"', $body);
    }

    public function testUnknownFormRedirectsToTheGrid(): void
    {
        $this->dispatch('backend/perfcommerce_forms/form/edit/form_id/999999');

        $this->assertRedirect($this->stringContains('perfcommerce_forms/form/index'));
        $this->assertSessionMessages($this->countOf(1), MessageInterface::TYPE_ERROR);
    }
}
