<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Delivery;

/**
 * Delivery method code => delivery (di.xml "deliveries" argument; other modules may add methods).
 */
class DeliveryPool
{
    /**
     * @param array<string,DeliveryInterface> $deliveries
     */
    public function __construct(
        private readonly array $deliveries = []
    ) {
        foreach ($deliveries as $code => $delivery) {
            if (!$delivery instanceof DeliveryInterface) {
                throw new \InvalidArgumentException(sprintf(
                    'Delivery "%s" must implement %s.',
                    $code,
                    DeliveryInterface::class
                ));
            }
        }
    }

    /**
     * The delivery of a method, or null.
     *
     * @param string $method
     * @return DeliveryInterface|null
     */
    public function get(string $method): ?DeliveryInterface
    {
        return $this->deliveries[$method] ?? null;
    }
}
