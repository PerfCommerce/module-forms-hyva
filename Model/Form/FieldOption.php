<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Form;

/**
 * One choice of a dropdown, radio or checkbox group field.
 */
class FieldOption
{
    /**
     * @param string $label
     * @param string $value
     * @param int $position
     */
    public function __construct(
        public readonly string $label,
        public readonly string $value,
        public readonly int $position = 0
    ) {
    }

    /**
     * Row for JSON storage.
     *
     * @return array{label: string, value: string, position: int}
     */
    public function toArray(): array
    {
        return ['label' => $this->label, 'value' => $this->value, 'position' => $this->position];
    }
}
