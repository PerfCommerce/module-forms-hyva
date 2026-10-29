<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Controller\Submit;

use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use PerfCommerce\Forms\Model\Security\FormKeyChecker;
use PerfCommerce\Forms\Model\Submission\RequestContextBuilder;
use PerfCommerce\Forms\Model\Submission\SubmitResult;
use PerfCommerce\Forms\Model\Submission\SubmitService;

/**
 * POST /pcforms/submit with a JSON body; answers JSON.
 *
 * The form key is checked by the CSRF validation (it is in the JSON body, which Magento's own validator doesn't read).
 */
class Index implements HttpPostActionInterface, CsrfAwareActionInterface
{
    public const MAX_BODY_BYTES = 131072;

    /**
     * Decoded body (read once).
     *
     * @var array<string,mixed>|null
     */
    private ?array $body = null;

    /**
     * @param RequestInterface $request
     * @param JsonFactory $jsonFactory
     * @param FormKeyChecker $formKeyChecker
     * @param RequestContextBuilder $contextBuilder
     * @param SubmitService $submitService
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly JsonFactory $jsonFactory,
        private readonly FormKeyChecker $formKeyChecker,
        private readonly RequestContextBuilder $contextBuilder,
        private readonly SubmitService $submitService
    ) {
    }

    /**
     * Validate and store the submission.
     *
     * @return Json
     */
    public function execute(): Json
    {
        $body = $this->body($this->request);
        $result = $body === null
            ? new SubmitResult(SubmitResult::BAD_REQUEST, (string) __('The request could not be read.'))
            : $this->submitService->submit($body, $this->contextBuilder->build($body));

        return $this->json($result);
    }

    /**
     * Form key from the JSON body.
     *
     * @param RequestInterface $request
     * @return bool|null
     */
    public function validateForCsrf(RequestInterface $request): ?bool
    {
        $body = $this->body($request);

        return $body !== null && $this->formKeyChecker->isValid($body['form_key'] ?? null);
    }

    /**
     * JSON 403 instead of Magento's redirect; no session message (it would show on the next page).
     *
     * @param RequestInterface $request
     * @return InvalidRequestException|null
     */
    public function createCsrfValidationException(RequestInterface $request): ?InvalidRequestException
    {
        $result = new SubmitResult(
            SubmitResult::FORBIDDEN,
            (string) __('Your session has expired. Please refresh the page and try again.')
        );
        return new InvalidRequestException($this->json($result));
    }

    /**
     * JSON result with the status code; never cached.
     *
     * @param SubmitResult $result
     * @return Json
     */
    private function json(SubmitResult $result): Json
    {
        $json = $this->jsonFactory->create();
        $json->setHttpResponseCode($result->httpCode);
        $json->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0', true);
        $json->setHeader('X-Robots-Tag', 'noindex, nofollow', true);
        $json->setData($result->toArray());

        return $json;
    }

    /**
     * The JSON body as an array, or null when it is missing, too large or not a JSON object.
     *
     * @param RequestInterface $request
     * @return array<string,mixed>|null
     */
    private function body(RequestInterface $request): ?array
    {
        if ($this->body !== null) {
            return $this->body;
        }
        $content = $request instanceof HttpRequest ? (string) $request->getContent() : '';
        if ($content === '' || strlen($content) > self::MAX_BODY_BYTES) {
            return null;
        }
        try {
            $decoded = json_decode($content, true, 8, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
        if (!is_array($decoded) || array_is_list($decoded)) {
            return null;
        }

        return $this->body = $decoded;
    }
}
