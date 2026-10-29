<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Form;

/**
 * Request-scoped record of the forms rendered on the page: a form renders once per page (its element IDs are derived
 * from the identifier, so cached HTML stays the same on every page).
 */
class RenderRegistry
{
    /**
     * @var array<string, true>
     */
    private array $rendered = [];

    /**
     * True the first time an identifier is claimed in this request.
     *
     * @param string $identifier
     * @return bool
     */
    public function claim(string $identifier): bool
    {
        if (isset($this->rendered[$identifier])) {
            return false;
        }
        $this->rendered[$identifier] = true;

        return true;
    }

    /**
     * Forget everything (tests simulating several requests).
     *
     * @return void
     */
    public function reset(): void
    {
        $this->rendered = [];
    }
}
