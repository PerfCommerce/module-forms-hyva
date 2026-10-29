<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Integration\Controller\Submit;

use Magento\Customer\Model\Session as CustomerSession;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Data\Form\FormKey;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;
use PerfCommerce\Forms\Api\Data\SubmissionInterface;
use PerfCommerce\Forms\Api\SubmissionRepositoryInterface;
use PerfCommerce\Forms\Controller\Submit\Index;
use PerfCommerce\Forms\Model\Security\CaptchaVerifier;
use PerfCommerce\Forms\Model\Submission\RequestContextBuilder;
use PerfCommerce\Forms\Model\Submission\SubmitService;
use PerfCommerce\Forms\Test\Integration\FormTestData;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;

/**
 * The submit endpoint: form key, reCAPTCHA, honeypot, rate limit, server-side validation, storage, JSON answers.
 */
#[CoversClass(Index::class)]
#[CoversClass(SubmitService::class)]
#[AppArea('frontend')]
#[DbIsolation(true)]
class IndexTest extends AbstractController
{
    protected function setUp(): void
    {
        parent::setUp();
        // Every test is a new visitor: a fresh client address (rate limit entries outlive the DB rollback).
        $this->_objectManager->removeSharedInstance(RemoteAddress::class);
        $this->_objectManager->removeSharedInstance(RequestContextBuilder::class);
        $this->_objectManager->removeSharedInstance(SubmitService::class);
        $this->_objectManager->removeSharedInstance(CaptchaVerifier::class);
        $this->freshFrontController();
        /** @var HttpRequest $request */
        $request = $this->getRequest();
        $request->getServer()->set(
            'REMOTE_ADDR',
            sprintf('10.%d.%d.%d', random_int(0, 255), random_int(0, 255), random_int(1, 254))
        );
    }

    #[Test]
    public function storesAValidSubmissionAndAnswersWithTheSuccessMessage(): void
    {
        $form = FormTestData::create('contact', ['show_newsletter' => 1]);

        [$code, $json] = $this->submit([
            'form' => 'contact',
            'store_id' => 99,
            'newsletter' => true,
            'page_url' => 'https://example.com/contact',
            'page_title' => 'Contact',
            'hutk' => str_repeat('a1', 16),
            'values' => [
                'name' => ' Jane ', 'email' => 'jane@example.com', 'topic' => 'support', 'message' => 'Hello',
                'is_admin' => '1',
            ],
        ]);

        self::assertSame(200, $code);
        self::assertSame(
            ['success' => true, 'title' => 'Thank you!', 'message' => '<p>We will be in touch.</p>'],
            $json
        );
        $submission = $this->latestSubmission();
        self::assertSame((int) $form->getFormId(), $submission->getFormId());
        self::assertSame('contact', $submission->getFormIdentifier());
        self::assertSame(1, $submission->getStoreId(), 'the posted store_id is ignored');
        self::assertNull($submission->getCustomerId());
        self::assertSame('pending', $submission->getStatus());
        self::assertSame('email', $submission->getDeliveryMethod());
        self::assertTrue($submission->isNewsletter());
        self::assertSame('Jane', $submission->getValue('name'));
        self::assertNull($submission->getValue('is_admin'), 'unknown keys are dropped');
        self::assertSame(['name', 'email', 'topic', 'message'], array_column($submission->getPayload(), 'name'));
        self::assertSame('https://example.com/contact', $submission->getPageUrl());
        self::assertSame(str_repeat('a1', 16), $submission->getHutk());
    }

    #[Test]
    public function rejectsAMissingOrWrongFormKeyWithJson403(): void
    {
        FormTestData::create('contact');

        [$code, $json] = $this->submit(['form' => 'contact', 'values' => $this->validValues()], 'wrong-key');

        self::assertSame(403, $code);
        self::assertFalse($json['success']);
        self::assertNull($this->latestSubmission());
    }

    #[Test]
    public function mapsValidationErrorsToFields(): void
    {
        FormTestData::create('contact');

        [$code, $json] = $this->submit(['form' => 'contact', 'consent' => false, 'values' => [
            'name' => '', 'email' => 'not-an-email', 'topic' => 'hacked', 'message' => ['array'],
        ]]);

        self::assertSame(422, $code);
        self::assertSame(['name', 'email', 'topic', 'message', 'consent'], array_keys($json['errors']));
        self::assertNull($this->latestSubmission());
    }

    #[Test]
    public function unknownInactiveAndOtherStoreFormsAre404(): void
    {
        FormTestData::create('off', ['is_active' => 0]);

        foreach (['nope', 'off', ''] as $identifier) {
            [$code] = $this->submit(['form' => $identifier, 'values' => $this->validValues()]);
            self::assertSame(404, $code, $identifier);
        }
    }

    #[Test]
    public function aFilledHoneypotGetsAFakeSuccessAndNothingIsStored(): void
    {
        FormTestData::create('contact');

        [$code, $json] = $this->submit([
            'form' => 'contact',
            'pc_website' => 'https://spam.example',
            'values' => $this->validValues(),
        ]);

        self::assertSame(200, $code);
        self::assertTrue($json['success']);
        self::assertNull($this->latestSubmission());
    }

    #[Test]
    #[Config('perfcommerce_forms/security/rate_limit_count', '2')]
    public function theRateLimitAnswers429AfterTheAllowedAttempts(): void
    {
        FormTestData::create('contact');

        $codes = [];
        for ($i = 0; $i < 3; $i++) {
            $this->nextRequest();
            [$codes[]] = $this->submit(['form' => 'contact', 'values' => $this->validValues()]);
        }

        self::assertSame([200, 200, 429], $codes);
    }

    #[Test]
    public function reCaptchaRejectsAnInvalidTokenAndAcceptsAValidOne(): void
    {
        FormTestData::create('contact');
        $tokens = [];
        $verifier = $this->createStub(CaptchaVerifier::class);
        $verifier->method('isEnabledFor')->willReturn(true);
        $verifier->method('verify')->willReturnCallback(static function (string $token) use (&$tokens): bool {
            $tokens[] = $token;
            return $token === 'good-token';
        });
        $this->_objectManager->addSharedInstance($verifier, CaptchaVerifier::class);

        [$rejected] = $this->submit(['form' => 'contact', 'values' => $this->validValues(),
            'g-recaptcha-response' => 'bad-token']);
        $this->nextRequest();
        [$accepted] = $this->submit(['form' => 'contact', 'values' => $this->validValues(),
            'g-recaptcha-response' => 'good-token']);

        self::assertSame([403, 200], [$rejected, $accepted]);
        self::assertSame(['bad-token', 'good-token'], $tokens);
    }

    #[Test]
    public function aFormWithReCaptchaTurnedOffIsNotVerified(): void
    {
        FormTestData::create('contact', ['recaptcha_enabled' => 0]);
        $verifier = $this->createMock(CaptchaVerifier::class);
        $verifier->method('isEnabledFor')->willReturn(false);
        $verifier->expects(self::never())->method('verify');
        $this->_objectManager->addSharedInstance($verifier, CaptchaVerifier::class);

        [$code] = $this->submit(['form' => 'contact', 'values' => $this->validValues()]);

        self::assertSame(200, $code);
    }

    #[Test]
    public function aRedirectFormAnswersWithTheStoreUrl(): void
    {
        FormTestData::create('go', ['success_type' => 'redirect', 'redirect_url' => '/thank-you']);

        [$code, $json] = $this->submit(['form' => 'go', 'values' => $this->validValues()]);

        self::assertSame(200, $code);
        self::assertMatchesRegularExpression('#^https?://[^/]+/(index\.php/)?thank-you$#', $json['redirect']);
    }

    #[Test]
    public function aBodyThatIsNotAJsonObjectIsRejected(): void
    {
        /** @var HttpRequest $request */
        $request = $this->getRequest();
        $request->setMethod(HttpRequest::METHOD_POST)->setContent('[1,2]');
        $this->dispatch('pcforms/submit');

        /** @var HttpResponse $response */
        $response = $this->getResponse();
        self::assertSame(403, $response->getHttpResponseCode(), 'no form key can be read');
    }

    #[Test]
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function aLoggedInCustomerIsLinked(): void
    {
        FormTestData::create('contact');
        /** @var CustomerInterface $customer */
        $customer = DataFixtureStorageManager::getStorage()->get('customer');
        $this->_objectManager->get(CustomerSession::class)->loginById((int) $customer->getId());

        [$code] = $this->submit(['form' => 'contact', 'values' => $this->validValues()]);

        self::assertSame(200, $code);
        self::assertSame((int) $customer->getId(), $this->latestSubmission()?->getCustomerId());
        $this->_objectManager->get(CustomerSession::class)->logout();
    }

    /**
     * POST a JSON body (with the session's form key unless given) and decode the answer.
     *
     * @param array<string,mixed> $body
     * @param string|null $formKey
     * @return array{0: int, 1: array<string,mixed>}
     */
    private function submit(array $body, ?string $formKey = null): array
    {
        $body += [
            'form_key' => $formKey ?? $this->_objectManager->get(FormKey::class)->getFormKey(),
            'consent' => true,
        ];
        /** @var HttpRequest $request */
        $request = $this->getRequest();
        $request->setMethod(HttpRequest::METHOD_POST)->setContent((string) json_encode($body));
        $this->dispatch('pcforms/submit');

        /** @var HttpResponse $response */
        $response = $this->getResponse();

        return [$response->getHttpResponseCode(), (array) json_decode((string) $response->getBody(), true)];
    }

    /**
     * Prepare another request from the same visitor.
     *
     * @return void
     */
    private function nextRequest(): void
    {
        /** @var HttpRequest $request */
        $request = $this->getRequest();
        $address = $request->getServer('REMOTE_ADDR');
        parent::resetRequest();
        $this->freshFrontController();
        $this->_objectManager->removeSharedInstance(\Magento\Framework\App\ResponseInterface::class);
        $this->_response = $this->_objectManager->get(\Magento\Framework\App\ResponseInterface::class);
        /** @var HttpRequest $request */
        $request = $this->getRequest();
        $request->getServer()->set('REMOTE_ADDR', $address);
    }

    /**
     * Core's FrontController validates the request (CSRF) only once per instance, and the instance is shared between
     * dispatches in a test process.
     *
     * @return void
     */
    private function freshFrontController(): void
    {
        $this->_objectManager->removeSharedInstance(\Magento\Framework\App\FrontController::class);
        $this->_objectManager->removeSharedInstance(\Magento\Framework\App\FrontControllerInterface::class);
    }

    /**
     * The newest submission, or null.
     *
     * @return SubmissionInterface|null
     */
    private function latestSubmission(): ?SubmissionInterface
    {
        $criteria = $this->_objectManager->create(SearchCriteriaBuilder::class)->create();
        $items = $this->_objectManager->get(SubmissionRepositoryInterface::class)->getList($criteria)->getItems();

        return $items ? end($items) : null;
    }

    /**
     * Valid values for the default test form.
     *
     * @return array<string,string>
     */
    private function validValues(): array
    {
        return ['name' => 'Jane', 'email' => 'jane@example.com', 'message' => 'Hello'];
    }
}
