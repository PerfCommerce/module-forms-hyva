<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Test\Unit\Model\Security;

use Magento\Framework\App\CacheInterface;
use PerfCommerce\Forms\Model\Config;
use PerfCommerce\Forms\Model\Security\RateLimiter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(RateLimiter::class)]
class RateLimiterTest extends TestCase
{
    /**
     * @var array<string, array{data: string, tags: string[], lifetime: int|null}>
     */
    private array $entries = [];

    #[Test]
    public function allowsTheLimitPerWindowAndAddress(): void
    {
        $limiter = $this->limiter(3, 600);
        $now = 1_800_000_000;

        self::assertTrue($limiter->hit('10.0.0.1', $now));
        self::assertTrue($limiter->hit('10.0.0.1', $now + 1));
        self::assertTrue($limiter->hit('10.0.0.1', $now + 2));
        self::assertFalse($limiter->hit('10.0.0.1', $now + 3));
        self::assertTrue($limiter->hit('10.0.0.2', $now + 3), 'other addresses have their own count');
        $nextWindow = (intdiv($now, 600) + 1) * 600;
        self::assertTrue($limiter->hit('10.0.0.1', $nextWindow), 'a new window starts a new count');
    }

    #[Test]
    public function storesOnlyAHashWithItsOwnTagAndExpiry(): void
    {
        $limiter = $this->limiter(5, 600);
        $limiter->hit('203.0.113.9', 1_800_000_100);

        self::assertCount(1, $this->entries);
        $key = (string) array_key_first($this->entries);
        self::assertStringNotContainsString('203.0.113.9', $key);
        self::assertSame([RateLimiter::CACHE_TAG], $this->entries[$key]['tags']);
        // Window 1_800_000_000…1_800_000_600: the entry lives until the window ends.
        self::assertSame(501, $this->entries[$key]['lifetime']);
    }

    #[Test]
    public function zeroTurnsTheLimitOff(): void
    {
        $limiter = $this->limiter(0, 600);

        for ($i = 0; $i < 20; $i++) {
            self::assertTrue($limiter->hit('10.0.0.1'));
        }
        self::assertSame([], $this->entries);
    }

    /**
     * Limiter on an in-memory cache.
     *
     * @param int $count
     * @param int $window
     * @return RateLimiter
     */
    private function limiter(int $count, int $window): RateLimiter
    {
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('load')->willReturnCallback(fn (string $id) => $this->entries[$id]['data'] ?? false);
        $cache->method('save')->willReturnCallback(
            function (string $data, string $id, array $tags = [], $lifetime = null): bool {
                $this->entries[$id] = ['data' => $data, 'tags' => $tags, 'lifetime' => $lifetime];
                return true;
            }
        );
        $config = $this->createConfiguredStub(Config::class, [
            'getRateLimitCount' => $count,
            'getRateLimitWindow' => $window,
        ]);

        return new RateLimiter($cache, $config);
    }
}
