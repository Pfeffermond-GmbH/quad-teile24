<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareMailBundle;

use Pickware\ApiErrorHandlingBundle\PickwareApiErrorHandlingBundle;
use Pickware\BundleInstaller\BundleInstaller;
use Pickware\BundleInstaller\BundleRegistration;
use Pickware\BusinessDomainBundle\PickwareBusinessDomainBundle;
use Pickware\DalBundle\PickwareDalBundle;
use Pickware\FeatureFlagBundle\PickwareFeatureFlagBundle;
use Pickware\InstallationLibrary\DependencyAwareTableDropper;
use Pickware\ShopwareMailBundle\Installation\PickwareShopwareMailBundleInstaller;
use Pickware\ValidationBundle\PickwareValidationBundle;
use Shopware\Core\Framework\Bundle;
use Shopware\Core\Framework\Migration\MigrationSource;
use Shopware\Core\Framework\Plugin\Context\InstallContext;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;
use Shopware\Core\Framework\Struct\Collection;

class PickwareShopwareMailBundle extends Bundle
{
    /**
     * @var class-string<Bundle>[]
     */
    public const ADDITIONAL_BUNDLES = [
        PickwareApiErrorHandlingBundle::class,
        PickwareBusinessDomainBundle::class,
        PickwareDalBundle::class,
        PickwareFeatureFlagBundle::class,
        PickwareValidationBundle::class,
    ];

    private static ?self $instance = null;
    private static bool $registered = false;
    private static bool $migrationsRegistered = false;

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
        if (self::$migrationsRegistered) {
            return;
        }
        $migrationsPath = self::getInstance()->getMigrationPath();
        $migrationNamespace = self::getInstance()->getMigrationNamespace();
        $migrationSource->addDirectory($migrationsPath, $migrationNamespace);

        self::$migrationsRegistered = true;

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

        self::$registered = false;
        self::$migrationsRegistered = false;
        self::$instance = null;
    }

    public function install(InstallContext $installContext): void
    {
        BundleInstaller::createForContainerAndClass($this->container, self::class)
            ->install(self::ADDITIONAL_BUNDLES, $installContext);

        PickwareShopwareMailBundleInstaller::initFromContainer($this->container)->install($installContext);
    }

    public function onAfterActivate(InstallContext $installContext): void
    {
        PickwareShopwareMailBundleInstaller::initFromContainer($this->container)->install($installContext);

        BundleInstaller::createForContainerAndClass($this->container, self::class)
            ->onAfterActivate(self::ADDITIONAL_BUNDLES, $installContext);
    }

    public function uninstall(UninstallContext $uninstallContext): void
    {
        if ($uninstallContext->keepUserData()) {
            return;
        }

        DependencyAwareTableDropper::createForContainer($this->container)->dropTables([
            'pickware_shopware_mail_template_mail_template',
            'pickware_shopware_mail_template_mail_template_translation',
        ]);
        BundleInstaller::createForContainerAndClass($this->container, self::class)->uninstall($uninstallContext);
    }
}
