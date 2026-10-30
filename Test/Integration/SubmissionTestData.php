<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Integration;

use Magento\TestFramework\Helper\Bootstrap;
use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Api\Data\SubmissionInterface;
use PerfCommerce\Forms\Api\Data\SubmissionInterfaceFactory;
use PerfCommerce\Forms\Api\SubmissionRepositoryInterface;

/**
 * Stores submissions for integration tests through the repository.
 */
class SubmissionTestData
{
    /**
     * Store a submission of a form (default test form fields), with overrides.
     *
     * @param FormInterface $form
     * @param array<string,mixed> $data
     * @return SubmissionInterface
     */
    public static function create(FormInterface $form, array $data = []): SubmissionInterface
    {
        $objectManager = Bootstrap::getObjectManager();
        $submission = $objectManager->get(SubmissionInterfaceFactory::class)->create();
        $submission->setFormId($form->getFormId())
            ->setFormIdentifier($form->getIdentifier())
            ->setFormTitle($form->getTitle())
            ->setStoreId(1)
            ->setStatus('failed')
            ->setDeliveryMethod($form->getDeliveryMethod())
            ->setPayload([
                ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'value' => 'Jane <script>x</script>'],
                ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => 'jane@example.com'],
                ['name' => 'topic', 'label' => 'Topic', 'type' => 'select', 'value' => 'support'],
                ['name' => 'message', 'label' => 'Message', 'type' => 'textarea', 'value' => "Hello\nthere"],
            ])
            ->addDeliveryLogEntry('failed', 'Earlier attempt failed.');
        /** @var \PerfCommerce\Forms\Model\Submission $submission */
        $submission->addData($data);

        return $objectManager->get(SubmissionRepositoryInterface::class)->save($submission);
    }
}
