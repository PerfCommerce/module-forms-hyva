<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Observer;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\Event\ManagerInterface as EventManager;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use PerfCommerce\Forms\Model\Cache\FormsTag;

/**
 * After the Forms or storefront reCAPTCHA configuration is saved, clean every cached form (block cache) and purge the
 * pages that show one (full page cache / Varnish through clean_cache_by_tags), because consent text, newsletter text
 * and the captcha markup are part of the cached HTML.
 */
class CleanFormsCacheOnConfigChange implements ObserverInterface
{
    /**
     * @param CacheInterface $cache
     * @param EventManager $eventManager
     * @param FormsTag $formsTag
     */
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly EventManager $eventManager,
        private readonly FormsTag $formsTag
    ) {
    }

    /**
     * Clean the generic form tag.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $this->cache->clean($this->formsTag->getIdentities());
        $this->eventManager->dispatch('clean_cache_by_tags', ['object' => $this->formsTag]);
    }
}
