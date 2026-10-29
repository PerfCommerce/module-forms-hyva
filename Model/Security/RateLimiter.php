<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Model\Security;

use Magento\Framework\App\CacheInterface;
use PerfCommerce\Forms\Model\Config;

/**
 * Submit attempts per IP address in a fixed time window, counted in Magento's cache (DECISIONS D6).
 *
 * Only a hash of the address is used as the key, and entries expire with the window. The entries carry their own tag,
 * not the module cache type's, so disabling or refreshing "PerfCommerce Forms" doesn't turn the limit off. Magento's
 * cache API has no atomic increment: concurrent requests may slip a little over the limit.
 */
class RateLimiter
{
    public const CACHE_TAG = 'PERFCOMMERCE_FORMS_RATE_LIMIT';
    private const KEY_PREFIX = 'pcforms_rate_';

    /**
     * @param CacheInterface $cache
     * @param Config $config
     */
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly Config $config
    ) {
    }

    /**
     * Count an attempt; false when the address already used up the window's limit.
     *
     * @param string $clientId IP address (hashed here)
     * @param int|null $now Unix time (tests)
     * @return bool
     */
    public function hit(string $clientId, ?int $now = null): bool
    {
        $limit = $this->config->getRateLimitCount();
        if ($limit === 0) {
            return true;
        }
        $window = $this->config->getRateLimitWindow();
        $now ??= time();
        $windowStart = intdiv($now, $window) * $window;
        $key = self::KEY_PREFIX . hash('sha256', $clientId . '|' . $windowStart);

        $count = (int) $this->cache->load($key);
        if ($count >= $limit) {
            return false;
        }
        $this->cache->save((string) ($count + 1), $key, [self::CACHE_TAG], $windowStart + $window - $now + 1);

        return true;
    }
}
