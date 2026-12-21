<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DalBundle;

use Doctrine\DBAL\Exception\ConnectionException;
use Pickware\BundleInstaller\BundleInstaller;
use Pickware\BundleInstaller\BundleRegistration;
use Pickware\ShopwarePlugins\ShopwareIntegrationTestPlugin\ShopwareIntegrationTestPlugin;
use Shopware\Core\Framework\Bundle;
use Shopware\Core\Framework\Migration\MigrationSource;
use Shopware\Core\Framework\Plugin\Context\InstallContext;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;
use Shopware\Core\Framework\Struct\Collection;
use Shopware\Core\Kernel;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\XmlFileLoader;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

class PickwareDalBundle extends Bundle
{
    /**
     * @var class-string<Bundle>[]
     */
    public const ADDITIONAL_BUNDLES = [];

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

        // @phpstan-ignore foreach.emptyArray (Registers bundles once they are added to ADDITIONAL_BUNDLES)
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

        // @phpstan-ignore foreach.emptyArray (Registers migrations once bundles are added to ADDITIONAL_BUNDLES)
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

    public function build(ContainerBuilder $containerBuilder): void
    {
        parent::build($containerBuilder);

        $containerBuilder->addCompilerPass(new DependencyInjection\DisableDalApiEndpointsCompilerPass());

        // Register test services. Should never be loaded in production.
        if (in_array(ShopwareIntegrationTestPlugin::class, $containerBuilder->getParameter('kernel.bundles'), true)) {
            $loader = new YamlFileLoader($containerBuilder, new FileLocator(__DIR__));
            $loader->load('../test/Assets/DependencyInjection/service.yaml');
            $xmlLoader = new XmlFileLoader($containerBuilder, new FileLocator(__DIR__));
            $xmlLoader->load('../test/ApiEndpoint/DependencyInjection/decorator.xml');
            $xmlLoader->load('../test/WriteRejection/DependencyInjection/subscriber.xml');
        }
    }

    public function boot(): void
    {
        parent::boot();

        // Our transactions lock rows to work with their latest committed state. From MariaDB 11.6.2 on,
        // innodb_snapshot_isolation is on by default and aborts such a transaction instead when another transaction
        // changed a locked row after this transaction's snapshot. The executable comment runs only on MariaDB 11.6.2
        // and later, so MySQL and older MariaDB versions, which do not abort, only set the user variable.
        try {
            Kernel::getConnection()->executeStatement(
                'SET @pickware_dal_bundle_session = 1 /*M!110602 , SESSION innodb_snapshot_isolation = OFF */',
            );
        } catch (ConnectionException) {
            // Shopware boots without a database when it builds assets or warms up caches in CI pipelines
            return;
        }
    }

    public function shutdown(): void
    {
        parent::shutdown();

        // Shopware may reboot the kernel under certain circumstances (e.g. plugin un-/installation) within a single
        // request. After the kernel was rebooted, our bundles have to be registered again.
        // We reset the registration flag when the kernel is shut down. This will cause the bundles to be registered
        // again in the (re)boot process.
        self::$registered = false;
    }

    public function install(InstallContext $installContext): void
    {
        BundleInstaller::createForContainerAndClass($this->container, self::class)
            ->install(self::ADDITIONAL_BUNDLES, $installContext);
    }

    public function onAfterActivate(InstallContext $installContext): void
    {
        BundleInstaller::createForContainerAndClass($this->container, self::class)
            ->onAfterActivate(self::ADDITIONAL_BUNDLES, $installContext);
    }

    public function uninstall(UninstallContext $uninstallContext): void
    {
        BundleInstaller::createForContainerAndClass($this->container, self::class)->uninstall($uninstallContext);
    }
}
