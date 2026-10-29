<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Submission;

/**
 * Outcome of a submit request, as returned to the browser.
 */
class SubmitResult
{
    public const OK = 200;
    public const BAD_REQUEST = 400;
    public const FORBIDDEN = 403;
    public const NOT_FOUND = 404;
    public const INVALID = 422;
    public const TOO_MANY = 429;

    /**
     * @param int $httpCode
     * @param string $message Success: HTML of the success message; error: plain text
     * @param string|null $title Success title
     * @param string|null $redirect Absolute URL to go to after success
     * @param array<string,string> $errors Field name => message
     * @param int|null $submissionId The stored submission (null for honeypot hits and errors)
     */
    public function __construct(
        public readonly int $httpCode,
        public readonly string $message = '',
        public readonly ?string $title = null,
        public readonly ?string $redirect = null,
        public readonly array $errors = [],
        public readonly ?int $submissionId = null
    ) {
    }

    /**
     * Whether the submission was accepted.
     *
     * @return bool
     */
    public function isSuccess(): bool
    {
        return $this->httpCode === self::OK;
    }

    /**
     * JSON body for the browser.
     *
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        if ($this->isSuccess()) {
            return array_filter(
                [
                    'success' => true,
                    'title' => $this->title,
                    'message' => $this->message,
                    'redirect' => $this->redirect,
                ],
                static fn (mixed $value): bool => $value !== null
            );
        }

        return array_filter(
            ['success' => false, 'message' => $this->message, 'errors' => $this->errors ?: null],
            static fn (mixed $value): bool => $value !== null
        );
    }
}
