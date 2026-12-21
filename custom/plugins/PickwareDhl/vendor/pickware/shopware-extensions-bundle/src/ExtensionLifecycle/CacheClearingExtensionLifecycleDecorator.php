<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareExtensionsBundle\ExtensionLifecycle;

use Shopware\Core\Framework\Adapter\Cache\CacheClearer;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Plugin\PluginManagementService;
use Shopware\Core\Framework\Store\Services\AbstractExtensionLifecycle;
use Shopware\Core\Framework\Store\Services\ExtensionLifecycleService;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;

/**
 * The cached container may still load shared bundles from a removed plugin's directory (#18503).
 */
#[AsDecorator(ExtensionLifecycleService::class)]
class CacheClearingExtensionLifecycleDecorator extends AbstractExtensionLifecycle
{
    public function __construct(
        #[AutowireDecorated]
        private readonly AbstractExtensionLifecycle $decorated,
        private readonly CacheClearer $cacheClearer,
    ) {}

    public function install(string $type, string $technicalName, Context $context): void
    {
        $this->decorated->install($type, $technicalName, $context);
    }

    public function update(string $type, string $technicalName, bool $allowNewPermissions, Context $context): void
    {
        $this->decorated->update($type, $technicalName, $allowNewPermissions, $context);
    }

    public function uninstall(string $type, string $technicalName, bool $keepUserData, Context $context): void
    {
        $this->decorated->uninstall($type, $technicalName, $keepUserData, $context);
    }

    public function activate(string $type, string $technicalName, Context $context): void
    {
        $this->decorated->activate($type, $technicalName, $context);
    }

    public function deactivate(string $type, string $technicalName, Context $context): void
    {
        $this->decorated->deactivate($type, $technicalName, $context);
    }

    public function remove(string $type, string $technicalName, bool $keepUserData, Context $context): void
    {
        $this->decorated->remove($type, $technicalName, $keepUserData, $context);

        // Only already loaded classes from here on: our own files may have been in the removed plugin's directory.
        if ($type !== PluginManagementService::PLUGIN) {
            return;
        }
        $this->cacheClearer->clearContainerCache();
        $this->cacheClearer->clear();
    }

    protected function getDecorated(): AbstractExtensionLifecycle
    {
        return $this->decorated;
    }
}
