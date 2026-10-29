<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Submission;

use Magento\Cms\Model\Template\FilterProvider;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\StoreManagerInterface;
use PerfCommerce\Forms\Api\Data\FormInterface;
use PerfCommerce\Forms\Api\Data\SubmissionInterface;
use PerfCommerce\Forms\Api\Data\SubmissionInterfaceFactory;
use PerfCommerce\Forms\Api\Data\SubmissionStatus;
use PerfCommerce\Forms\Api\Data\SuccessType;
use PerfCommerce\Forms\Api\SubmissionRepositoryInterface;
use PerfCommerce\Forms\Model\Delivery\Dispatcher;
use PerfCommerce\Forms\Model\Form\FormResolver;
use PerfCommerce\Forms\Model\Security\CaptchaVerifier;
use PerfCommerce\Forms\Model\Security\Honeypot;
use PerfCommerce\Forms\Model\Security\RateLimiter;
use Psr\Log\LoggerInterface;

/**
 * Handles a submit request after the form key check (the controller's CSRF validation):
 * form → reCAPTCHA → honeypot + rate limit → schema validation → store → hand over for delivery (Dispatcher).
 */
class SubmitService
{
    /**
     * @param FormResolver $formResolver
     * @param CaptchaVerifier $captchaVerifier
     * @param Honeypot $honeypot
     * @param RateLimiter $rateLimiter
     * @param PayloadValidator $payloadValidator
     * @param SubmissionInterfaceFactory $submissionFactory
     * @param SubmissionRepositoryInterface $submissionRepository
     * @param FilterProvider $filterProvider
     * @param StoreManagerInterface $storeManager
     * @param Dispatcher $dispatcher
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly FormResolver $formResolver,
        private readonly CaptchaVerifier $captchaVerifier,
        private readonly Honeypot $honeypot,
        private readonly RateLimiter $rateLimiter,
        private readonly PayloadValidator $payloadValidator,
        private readonly SubmissionInterfaceFactory $submissionFactory,
        private readonly SubmissionRepositoryInterface $submissionRepository,
        private readonly FilterProvider $filterProvider,
        private readonly StoreManagerInterface $storeManager,
        private readonly Dispatcher $dispatcher,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Process a submit request body.
     *
     * @param array<string,mixed> $body
     * @param RequestContext $context
     * @return SubmitResult
     */
    public function submit(array $body, RequestContext $context): SubmitResult
    {
        $identifier = is_string($body['form'] ?? null) ? $body['form'] : '';
        $form = $identifier !== '' && !ctype_digit($identifier)
            ? $this->formResolver->resolve($identifier, $context->storeId)
            : null;
        if ($form === null) {
            return new SubmitResult(SubmitResult::NOT_FOUND, (string) __('This form is not available.'));
        }

        if ($this->captchaVerifier->isEnabledFor($form, $context->storeId)) {
            $token = $body[CaptchaVerifier::TOKEN_FIELD] ?? '';
            if (!$this->captchaVerifier->verify(is_string($token) ? $token : '')) {
                return new SubmitResult(
                    SubmitResult::FORBIDDEN,
                    (string) __('The spam protection didn\'t accept this submission. Please try again.')
                );
            }
        }

        if ($this->honeypot->isTriggered($body)) {
            $this->logger->info('PerfCommerce_Forms: honeypot filled, submission dropped', [
                'form' => $form->getIdentifier(),
            ]);
            // Bots get the normal answer, so they don't learn anything.
            return $this->success($form, $context, null);
        }

        if (!$this->rateLimiter->hit($context->clientIp)) {
            return new SubmitResult(
                SubmitResult::TOO_MANY,
                (string) __('Too many submissions. Please try again in a few minutes.')
            );
        }

        $result = $this->payloadValidator->validate(
            $form->getFields(),
            $body['values'] ?? [],
            $body['consent'] ?? false
        );
        if (!$result->isValid()) {
            return new SubmitResult(
                SubmitResult::INVALID,
                (string) ($result->errors['form'] ?? __('Please check the highlighted fields.')),
                errors: array_diff_key($result->errors, ['form' => true])
            );
        }

        try {
            $submission = $this->store($form, $result->payload, $body, $context);
        } catch (LocalizedException $e) {
            $this->logger->error('PerfCommerce_Forms: could not store a submission: ' . $e->getMessage(), [
                'form' => $form->getIdentifier(),
            ]);
            return new SubmitResult(
                SubmitResult::BAD_REQUEST,
                (string) __('Sorry, your message could not be sent. Please try again later.')
            );
        }

        $submissionId = $submission->getSubmissionId();
        $this->dispatcher->dispatch($submission);

        return $this->success($form, $context, $submissionId);
    }

    /**
     * Store the validated submission as pending.
     *
     * @param FormInterface $form
     * @param array<int,array<string,mixed>> $payload
     * @param array<string,mixed> $body
     * @param RequestContext $context
     * @return SubmissionInterface
     * @throws LocalizedException
     */
    private function store(
        FormInterface $form,
        array $payload,
        array $body,
        RequestContext $context
    ): SubmissionInterface {
        $submission = $this->submissionFactory->create();
        $submission->setFormId($form->getFormId())
            ->setFormIdentifier($form->getIdentifier())
            ->setFormTitle($form->getTitle())
            ->setStoreId($context->storeId)
            ->setCustomerId($context->customerId)
            ->setStatus(SubmissionStatus::Pending->value)
            ->setDeliveryMethod($form->getDeliveryMethod())
            ->setPayload($payload)
            ->setNewsletter($form->isShowNewsletter() && ($body['newsletter'] ?? false) === true)
            ->setCurrencyCode($context->currencyCode)
            ->setPageUrl($context->pageUrl)
            ->setPageTitle($context->pageTitle)
            ->setHutk($context->hutk);

        return $this->submissionRepository->save($submission);
    }

    /**
     * Success answer: the form's message (CMS directives applied) or its redirect URL.
     *
     * @param FormInterface $form
     * @param RequestContext $context
     * @param int|null $submissionId
     * @return SubmitResult
     */
    private function success(FormInterface $form, RequestContext $context, ?int $submissionId): SubmitResult
    {
        if ($form->getSuccessType() === SuccessType::Redirect->value && $form->getRedirectUrl()) {
            return new SubmitResult(
                SubmitResult::OK,
                redirect: $this->absoluteUrl((string) $form->getRedirectUrl(), $context->storeId),
                submissionId: $submissionId
            );
        }

        return new SubmitResult(
            SubmitResult::OK,
            $this->filterMessage((string) $form->getSuccessMessage(), $context->storeId),
            $form->getSuccessTitle(),
            submissionId: $submissionId
        );
    }

    /**
     * A store path becomes a URL of the store view; http(s) URLs are kept.
     *
     * @param string $url
     * @param int $storeId
     * @return string
     */
    private function absoluteUrl(string $url, int $storeId): string
    {
        if (!str_starts_with($url, '/')) {
            return $url;
        }
        /** @var \Magento\Store\Model\Store $store */
        $store = $this->storeManager->getStore($storeId);

        return rtrim($store->getBaseUrl(), '/') . $url;
    }

    /**
     * Success message HTML with CMS directives applied for the store view.
     *
     * @param string $html
     * @param int $storeId
     * @return string
     */
    private function filterMessage(string $html, int $storeId): string
    {
        try {
            /** @var \Magento\Cms\Model\Template\Filter $filter */
            $filter = $this->filterProvider->getBlockFilter();

            return $filter->setStoreId($storeId)->filter($html);
        } catch (\Exception $e) {
            $this->logger->error('PerfCommerce_Forms: could not filter the success message: ' . $e->getMessage());
            return '';
        }
    }
}
