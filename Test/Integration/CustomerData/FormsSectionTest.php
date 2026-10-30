<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Integration\CustomerData;

use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\CustomerData\SectionPoolInterface;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PerfCommerce\Forms\CustomerData\FormsSection;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The "perfcommerce-forms" private section for prefill.
 */
#[CoversClass(FormsSection::class)]
#[AppArea('frontend')]
#[DbIsolation(true)]
class FormsSectionTest extends TestCase
{
    #[Test]
    public function isEmptyForGuests(): void
    {
        self::assertSame([], array_diff_key($this->section(), ['data_id' => true]));
    }

    #[Test]
    #[DataFixture(CustomerFixture::class, [
        'firstname' => 'Erika',
        'lastname' => 'Test',
        'email' => 'erika.test@example.com',
        'addresses' => [['telephone' => '+49 30 123456', 'default_billing' => true, 'default_shipping' => true]],
    ], 'customer')]
    public function holdsTheLoggedInCustomersDetails(): void
    {
        /** @var CustomerInterface $customer */
        $customer = DataFixtureStorageManager::getStorage()->get('customer');
        $session = Bootstrap::getObjectManager()->get(CustomerSession::class);
        $session->loginById((int) $customer->getId());
        try {
            self::assertSame([
                'firstname' => 'Erika',
                'lastname' => 'Test',
                'email' => 'erika.test@example.com',
                'telephone' => '+49 30 123456',
            ], array_diff_key($this->section(), ['data_id' => true]));
        } finally {
            $session->logout();
        }
    }

    /**
     * The section as the section pool delivers it.
     *
     * @return array<string,mixed>
     */
    private function section(): array
    {
        $data = Bootstrap::getObjectManager()->create(SectionPoolInterface::class)
            ->getSectionsData(['perfcommerce-forms']);

        return (array) ($data['perfcommerce-forms'] ?? []);
    }
}
