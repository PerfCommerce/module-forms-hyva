<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Integration\Controller\Adminhtml\Submission;

use Magento\Framework\Acl\Builder as AclBuilder;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\TestCase\AbstractBackendController;
use PerfCommerce\Forms\Test\Integration\FormTestData;
use PerfCommerce\Forms\Test\Integration\SubmissionTestData;

/**
 * The payload viewer (ACL tests inherited): readable, escaped values; Resend only with its permission.
 *
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
class ViewTest extends AbstractBackendController
{
    /**
     * @var string
     */
    protected $resource = 'PerfCommerce_Forms::submissions';

    /**
     * @var string
     */
    protected $uri = 'backend/perfcommerce_forms/submission/view/id/1';

    public function testShowsReadableEscapedValuesAndTheDeliveryLog(): void
    {
        $submission = SubmissionTestData::create(FormTestData::create('contact'));

        $this->dispatch('backend/perfcommerce_forms/submission/view/id/' . $submission->getSubmissionId());
        $body = $this->body();

        self::assertStringContainsString('Jane &lt;script&gt;x&lt;/script&gt;', $body);
        self::assertStringNotContainsString('<script>x</script>', $body);
        self::assertStringContainsString('<td>Support</td>', $body, 'option label');
        self::assertMatchesRegularExpression('#Hello<br\s*/?>\s*there#', $body);
        self::assertStringContainsString('Earlier attempt failed.', $body);
        self::assertStringContainsString('submission/resend/id/' . $submission->getSubmissionId(), $body);
    }

    public function testResendIsHiddenWithoutItsPermission(): void
    {
        $submission = SubmissionTestData::create(FormTestData::create('contact'));
        /** @var \Magento\User\Model\User $user */
        $user = $this->_auth->getUser();
        $this->_objectManager->get(AclBuilder::class)->getAcl()
            ->deny($user->getRoles(), 'PerfCommerce_Forms::submissions_resend');

        $this->dispatch('backend/perfcommerce_forms/submission/view/id/' . $submission->getSubmissionId());

        self::assertStringNotContainsString('submission/resend/id/', $this->body());
    }

    public function testUnknownSubmissionRedirectsToTheGrid(): void
    {
        $this->dispatch('backend/perfcommerce_forms/submission/view/id/999999');

        $this->assertRedirect($this->stringContains('perfcommerce_forms/submission/index'));
        $this->assertSessionMessages($this->countOf(1), MessageInterface::TYPE_ERROR);
    }

    /**
     * @return string
     */
    private function body(): string
    {
        /** @var HttpResponse $response */
        $response = $this->getResponse();

        return (string) $response->getBody();
    }
}
