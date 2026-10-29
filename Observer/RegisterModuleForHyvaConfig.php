<?php
/**
 * Copyright © PerfCommerce. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace PerfCommerce\Forms\Observer;

use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Filesystem\DirectoryList;

/**
 * Adds this module to app/etc/hyva-themes.json (bin/magento hyva:config:generate), so the theme's Tailwind build
 * scans its templates and PHP class strings.
 */
class RegisterModuleForHyvaConfig implements ObserverInterface
{
    /**
     * @param ComponentRegistrar $componentRegistrar
     * @param DirectoryList $directoryList
     */
    public function __construct(
        private readonly ComponentRegistrar $componentRegistrar,
        private readonly DirectoryList $directoryList
    ) {
    }

    /**
     * Append {"src": "<module path relative to the Magento root>"} to config.extensions.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $config = $observer->getData('config');
        $path = (string) $this->componentRegistrar->getPath(ComponentRegistrar::MODULE, 'PerfCommerce_Forms');
        $extensions = $config->hasData('extensions') ? $config->getData('extensions') : [];
        $root = rtrim($this->directoryList->getRoot(), '/') . '/';
        $extensions[] = ['src' => str_starts_with($path, $root) ? substr($path, strlen($root)) : $path];
        $config->setData('extensions', $extensions);
    }
}
