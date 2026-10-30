<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\CustomerData;

use Magento\Customer\Api\AddressRepositoryInterface;
use Magento\Customer\CustomerData\SectionSourceInterface;
use Magento\Customer\Helper\Session\CurrentCustomer;
use Magento\Framework\Exception\LocalizedException;

/**
 * Private section "perfcommerce-forms": the logged-in customer's details for form prefill in the browser (the form HTML
 * is cached and never contains them, DECISIONS D13). Empty for guests.
 */
class FormsSection implements SectionSourceInterface
{
    /**
     * @param CurrentCustomer $currentCustomer
     * @param AddressRepositoryInterface $addressRepository
     */
    public function __construct(
        private readonly CurrentCustomer $currentCustomer,
        private readonly AddressRepositoryInterface $addressRepository
    ) {
    }

    /**
     * Firstname, lastname, email and telephone (default billing address) of the customer.
     *
     * @return array<string,string>
     */
    public function getSectionData()
    {
        if (!$this->currentCustomer->getCustomerId()) {
            return [];
        }
        $customer = $this->currentCustomer->getCustomer();

        return [
            'firstname' => (string) $customer->getFirstname(),
            'lastname' => (string) $customer->getLastname(),
            'email' => (string) $customer->getEmail(),
            'telephone' => $this->telephone((string) $customer->getDefaultBilling()),
        ];
    }

    /**
     * Telephone of the default billing address ('' when there is none).
     *
     * @param string $addressId
     * @return string
     */
    private function telephone(string $addressId): string
    {
        if ($addressId === '') {
            return '';
        }
        try {
            return (string) $this->addressRepository->getById((int) $addressId)->getTelephone();
        } catch (LocalizedException) {
            return '';
        }
    }
}
