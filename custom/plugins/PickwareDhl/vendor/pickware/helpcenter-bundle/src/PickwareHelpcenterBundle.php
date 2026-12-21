<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\HelpcenterBundle;

use Pickware\BundleInstaller\BundleRegistration;
use Pickware\FeatureFlagBundle\PickwareFeatureFlagBundle;
use Shopware\Core\Framework\Bundle;
use Shopware\Core\Framework\Migration\MigrationSource;
use Shopware\Core\Framework\Struct\Collection;

class PickwareHelpcenterBundle extends Bundle
{
    /**
     * @var class-string<Bundle>[]
     */
    public const ADDITIONAL_BUNDLES = [
        PickwareFeatureFlagBundle::class,
    ];

    private static ?self $instance = null;
    private static bool $registered = false;

    /**
     * @param Collection<Bundle> $bundleCollection
     */
    public static function register(Collection $bundleCollection): void
    {
        if (self::$registered && BundleRegistration::shouldSkipRepeatedRegistration(self::getInstance(), $bundleCollection)) {
            return;
        }

        $bundleCollection->add(self::getInstance());
        self::$registered = true;

        foreach (self::ADDITIONAL_BUNDLES as $bundle) {
            $bundle::register($bundleCollection);
        }
    }

    public static function registerMigrations(MigrationSource $migrationSource): void
    {
        foreach (self::ADDITIONAL_BUNDLES as $bundle) {
            $bundle::registerMigrations($migrationSource);
        }
    }

    public static function getInstance(): self
    {
        if (!self::$instance) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function shutdown(): void
    {
        parent::shutdown();

        // Shopware may reboot the kernel under certain circumstances (e.g. plugin un-/installation) within a single
        // request. After the kernel was rebooted, our bundles have to be registered again.
        self::$registered = false;
    }
}
