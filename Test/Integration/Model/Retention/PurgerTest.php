<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Integration\Model\Retention;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PerfCommerce\Forms\Api\SubmissionRepositoryInterface;
use PerfCommerce\Forms\Model\Retention\Purger;
use PerfCommerce\Forms\Test\Integration\FormTestData;
use PerfCommerce\Forms\Test\Integration\SubmissionTestData;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Retention: submissions older than the configured days are deleted.
 */
#[CoversClass(Purger::class)]
#[DbIsolation(true)]
class PurgerTest extends TestCase
{
    #[Test]
    #[Config('perfcommerce_forms/retention/days', '30')]
    public function deletesOnlySubmissionsOlderThanTheRetentionPeriod(): void
    {
        $form = FormTestData::create('contact');
        $now = new \DateTimeImmutable('2026-07-31 12:00:00', new \DateTimeZone('UTC'));
        $old = SubmissionTestData::create($form, ['created_at' => '2026-07-01 11:59:59']);
        $recent = SubmissionTestData::create($form, ['created_at' => '2026-07-01 12:00:01']);
        $purger = Bootstrap::getObjectManager()->get(Purger::class);
        $repository = Bootstrap::getObjectManager()->get(SubmissionRepositoryInterface::class);

        self::assertGreaterThanOrEqual(1, $purger->purge(null, $now));

        self::assertSame((int) $recent->getSubmissionId(), $repository->getById((int) $recent->getSubmissionId())
            ->getSubmissionId());
        $this->expectException(NoSuchEntityException::class);
        $repository->getById((int) $old->getSubmissionId());
    }

    #[Test]
    #[Config('perfcommerce_forms/retention/days', '0')]
    public function zeroKeepsEverything(): void
    {
        $submission = SubmissionTestData::create(FormTestData::create('keep'), ['created_at' => '2000-01-01 00:00:00']);

        self::assertSame(0, Bootstrap::getObjectManager()->get(Purger::class)->purge());
        self::assertNotNull(Bootstrap::getObjectManager()->get(SubmissionRepositoryInterface::class)
            ->getById((int) $submission->getSubmissionId()));
    }
}
