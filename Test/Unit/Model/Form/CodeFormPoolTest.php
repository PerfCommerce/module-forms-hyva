<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Unit\Model\Form;

use Magento\Framework\App\State as AppState;
use PerfCommerce\Forms\Model\Form\CodeForm;
use PerfCommerce\Forms\Model\Form\CodeFormBuilder;
use PerfCommerce\Forms\Model\Form\CodeFormPool;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

#[CoversClass(CodeFormPool::class)]
class CodeFormPoolTest extends TestCase
{
    #[Test]
    public function buildsADeclaredFormOnceAndKnowsItsIdentifiers(): void
    {
        $form = $this->createStub(CodeForm::class);
        $builder = $this->createMock(CodeFormBuilder::class);
        $builder->expects(self::once())->method('build')->with('code-callback', ['title' => 'Callback'])
            ->willReturn($form);
        $pool = $this->pool($builder, AppState::MODE_PRODUCTION);

        self::assertSame($form, $pool->get(' CODE-CALLBACK '));
        self::assertSame($form, $pool->get('code-callback'));
        self::assertNull($pool->get('code-unknown'));
        self::assertSame(['code-callback'], $pool->getIdentifiers());
        self::assertTrue($pool->isCodeIdentifier('code-x'));
        self::assertFalse($pool->isCodeIdentifier('contact'));
    }

    #[Test]
    public function anInvalidDeclarationThrowsInDeveloperMode(): void
    {
        $builder = $this->createStub(CodeFormBuilder::class);
        $builder->method('build')->willThrowException(new \InvalidArgumentException('Invalid form declared in code'));

        $this->expectException(\InvalidArgumentException::class);
        $this->pool($builder, AppState::MODE_DEVELOPER)->get('code-callback');
    }

    #[Test]
    public function anInvalidDeclarationIsLoggedAndMissingOtherwise(): void
    {
        $builder = $this->createStub(CodeFormBuilder::class);
        $builder->method('build')->willThrowException(new \InvalidArgumentException('Invalid form declared in code'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('error')
            ->with('PerfCommerce_Forms: Invalid form declared in code');

        $pool = new CodeFormPool(
            $builder,
            $this->createConfiguredStub(AppState::class, ['getMode' => AppState::MODE_PRODUCTION]),
            $logger,
            ['code-callback' => ['title' => 'Callback']]
        );

        self::assertNull($pool->get('code-callback'));
        self::assertNull($pool->get('code-callback'), 'built (and logged) once');
    }

    /**
     * @param CodeFormBuilder $builder
     * @param string $mode
     * @return CodeFormPool
     */
    private function pool(CodeFormBuilder $builder, string $mode): CodeFormPool
    {
        return new CodeFormPool(
            $builder,
            $this->createConfiguredStub(AppState::class, ['getMode' => $mode]),
            $this->createStub(LoggerInterface::class),
            ['code-callback' => ['title' => 'Callback']]
        );
    }
}
