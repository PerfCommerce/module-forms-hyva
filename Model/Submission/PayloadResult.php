<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Submission;

/**
 * Outcome of the server-side validation: the normalised payload, or the errors per field.
 */
class PayloadResult
{
    /**
     * @param array<int,array<string,mixed>> $payload
     * @param array<string,string> $errors Field name (or "consent", "form") => message
     */
    public function __construct(
        public readonly array $payload,
        public readonly array $errors
    ) {
    }

    /**
     * Whether everything is valid.
     *
     * @return bool
     */
    public function isValid(): bool
    {
        return $this->errors === [];
    }
}
