<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Integration\Controller\Adminhtml\Form;

/**
 * The form grid renders for admins with PerfCommerce_Forms::forms (ACL tests inherited).
 *
 * @magentoAppArea adminhtml
 */
class IndexTest extends FormControllerTestCase
{
    /**
     * @var string
     */
    protected $uri = 'backend/perfcommerce_forms/form/index';

    public function testGridRenders(): void
    {
        $this->dispatch($this->uri);

        self::assertStringContainsString('perfcommerce_forms_form_listing', $this->body());
    }
}
