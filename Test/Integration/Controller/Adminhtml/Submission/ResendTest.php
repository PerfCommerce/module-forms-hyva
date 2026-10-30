<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Integration\Controller\Adminhtml\Submission;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\TestCase\AbstractBackendController;
use PerfCommerce\Forms\Api\SubmissionRepositoryInterface;
use PerfCommerce\Forms\Test\Integration\FormTestData;
use PerfCommerce\Forms\Test\Integration\SubmissionTestData;

/**
 * Resend from the view page and the grid; mass delete. ACL tests inherited (resend permission).
 * (One dispatch per test: the shared front controller doesn't run a second admin request reliably.)
 *
 * Base sends asynchronously by default, so a resent email submission is "delivered" once Base has queued the email.
 *
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
class ResendTest extends AbstractBackendController
{
    /**
     * @var string
     */
    protected $resource = 'PerfCommerce_Forms::submissions_resend';

    /**
     * @var string
     */
    protected $uri = 'backend/perfcommerce_forms/submission/resend';

    /**
     * @var string
     */
    protected $httpMethod = HttpRequest::METHOD_POST;

    #[Config('perfcommerce_base/email/async', 1)]
    public function testResendDeliversAFailedSubmissionAgain(): void
    {
        $submission = SubmissionTestData::create(FormTestData::create('contact'));

        $this->post($this->uri, ['id' => (string) $submission->getSubmissionId()]);

        $this->assertRedirect($this->stringContains('submission/view/id/' . $submission->getSubmissionId()));
        $this->assertSessionMessages(
            $this->containsEqual('The submission has been delivered again.'),
            MessageInterface::TYPE_SUCCESS
        );
        $reloaded = $this->repository()->getById((int) $submission->getSubmissionId());
        self::assertSame('delivered', $reloaded->getStatus());
        self::assertSame(['failed', 'delivered'], array_column($reloaded->getDeliveryLog(), 'status'));
    }

    public function testResendOfASubmissionWhoseFormWasDeletedFails(): void
    {
        $form = FormTestData::create('gone');
        $submission = SubmissionTestData::create($form);
        $this->_objectManager->get(\PerfCommerce\Forms\Api\FormRepositoryInterface::class)->delete($form);

        $this->post($this->uri, ['id' => (string) $submission->getSubmissionId()]);

        $this->assertSessionMessages(
            $this->containsEqual('The submission could not be delivered: The form no longer exists.'),
            MessageInterface::TYPE_ERROR
        );
        $reloaded = $this->repository()->getById((int) $submission->getSubmissionId());
        self::assertNull($reloaded->getFormId(), 'kept with form_id NULL (ON DELETE SET NULL)');
        self::assertSame('gone', $reloaded->getFormIdentifier());
    }

    #[Config('perfcommerce_base/email/async', 1)]
    public function testMassResend(): void
    {
        $form = FormTestData::create('contact');
        $first = SubmissionTestData::create($form);
        $second = SubmissionTestData::create($form);
        $ids = [(string) $first->getSubmissionId(), (string) $second->getSubmissionId()];

        $this->post('backend/perfcommerce_forms/submission/massResend', [
            'selected' => $ids,
            'namespace' => 'perfcommerce_forms_submission_listing',
        ]);
        $this->assertSessionMessages(
            $this->containsEqual('2 submission(s) have been delivered again.'),
            MessageInterface::TYPE_SUCCESS
        );
        self::assertSame('delivered', $this->repository()->getById((int) $first->getSubmissionId())->getStatus());
    }

    public function testMassDelete(): void
    {
        $form = FormTestData::create('contact');
        $first = SubmissionTestData::create($form);
        $second = SubmissionTestData::create($form);
        $ids = [(string) $first->getSubmissionId(), (string) $second->getSubmissionId()];

        $this->post('backend/perfcommerce_forms/submission/massDelete', [
            'selected' => $ids,
            'namespace' => 'perfcommerce_forms_submission_listing',
        ]);
        $this->expectException(NoSuchEntityException::class);
        $this->repository()->getById((int) $first->getSubmissionId());
    }

    /**
     * POST to an admin URL.
     *
     * @param string $uri
     * @param array<string,mixed> $data
     * @return void
     */
    private function post(string $uri, array $data): void
    {
        /** @var HttpRequest $request */
        $request = $this->getRequest();
        $request->setMethod(HttpRequest::METHOD_POST)->setPostValue($data);
        $this->dispatch($uri);
    }

    /**
     * @return SubmissionRepositoryInterface
     */
    private function repository(): SubmissionRepositoryInterface
    {
        return $this->_objectManager->create(SubmissionRepositoryInterface::class);
    }
}
