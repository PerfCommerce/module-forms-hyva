<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Integration\Controller\Adminhtml\Form;

use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\TestFramework\TestCase\AbstractBackendController;
use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Model\FormRepository;

/**
 * Helpers for the form admin controller tests.
 */
abstract class FormControllerTestCase extends AbstractBackendController
{
    /**
     * @var string
     */
    protected $resource = 'PerfCommerce_Forms::forms';

    /**
     * Load a form with a fresh repository.
     *
     * @param string $identifier
     * @return FormInterface
     */
    protected function loadForm(string $identifier): FormInterface
    {
        return $this->_objectManager->create(FormRepository::class)->getByIdentifier($identifier, 1);
    }

    /**
     * Body of the last response.
     *
     * @return string
     */
    protected function body(): string
    {
        /** @var HttpResponse $response */
        $response = $this->getResponse();

        return (string) $response->getBody();
    }
}
