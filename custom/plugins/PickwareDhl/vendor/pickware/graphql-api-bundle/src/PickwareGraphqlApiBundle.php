<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle;

use Doctrine\DBAL\Connection;
use League\Flysystem\FilesystemOperator;
use Pickware\ApiErrorHandlingBundle\PickwareApiErrorHandlingBundle;
use Pickware\BundleInstaller\BundleRegistration;
use Pickware\BusinessDomainBundle\PickwareBusinessDomainBundle;
use Pickware\DalBundle\PickwareDalBundle;
use Pickware\FeatureFlagBundle\PickwareFeatureFlagBundle;
use Pickware\GraphqlApiBundle\Installation\PickwareGraphqlApiBundleInstaller;
use Pickware\GraphqlApiBundle\StagedUpload\StagedUploadService;
use Pickware\GraphqlBundle\PickwareGraphqlBundle;
use Pickware\InstallationLibrary\BundleMigrationDropper;
use Pickware\InstallationLibrary\DependencyAwareTableDropper;
use Pickware\LockingBundle\PickwareLockingBundle;
use Pickware\ShopwarePlugins\ShopwareIntegrationTestPlugin\ShopwareIntegrationTestPlugin;
use Pickware\ValidationBundle\PickwareValidationBundle;
use Shopware\Core\Framework\Adapter\Filesystem\PrefixFilesystem;
use Shopware\Core\Framework\Bundle;
use Shopware\Core\Framework\Migration\MigrationSource;
use Shopware\Core\Framework\Plugin\Context\InstallContext;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;
use Shopware\Core\Framework\Struct\Collection;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

/**
 * Exposes the public `/api/graphql/{version}` (Cloud) or `/api/graphql` (on premises) HTTP endpoint; opt-in
 * companion to `pickware/graphql-bundle` (the engine).
 */
class PickwareGraphqlApiBundle extends Bundle
{
    /**
     * @var class-string<Bundle>[]
     */
    public const ADDITIONAL_BUNDLES = [
        PickwareApiErrorHandlingBundle::class,
        PickwareBusinessDomainBundle::class,
        PickwareDalBundle::class,
        PickwareFeatureFlagBundle::class,
        PickwareGraphqlBundle::class,
        PickwareLockingBundle::class,
        PickwareValidationBundle::class,
    ];

    private static ?PickwareGraphqlApiBundle $instance = null;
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
        foreach (self::ADDITIONAL_BUNDLES as $bundle) {
            $bundle::register($bundleCollection);
        }

        self::$registered = true;
    }

    public static function registerMigrations(MigrationSource $migrationSource): void
    {
        if (self::$migrationsRegistered) {
            return;
        }

        $bundle = self::getInstance();
        $migrationSource->addDirectory($bundle->getMigrationPath(), $bundle->getMigrationNamespace());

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

    public function install(InstallContext $installContext): void
    {
        PickwareGraphqlApiBundleInstaller::initFromContainer($this->container)->install($installContext);
    }

    public function onAfterActivate(InstallContext $installContext): void
    {
        PickwareGraphqlApiBundleInstaller::initFromContainer($this->container)->onAfterActivate($installContext);
    }

    public function uninstall(UninstallContext $uninstallContext): void
    {
        if ($uninstallContext->keepUserData()) {
            return;
        }

        $this->container->get(Connection::class)->executeStatement(
            'DELETE FROM `system_config` WHERE `configuration_key` LIKE :prefix',
            ['prefix' => 'PickwareGraphqlApiBundle.config.%'],
        );
        /** @var FilesystemOperator $shopwarePrivateFilesystem */
        $shopwarePrivateFilesystem = $this->container->get('shopware.filesystem.private');
        // The bundle's own services are not in the container that uninstalls it.
        (new PrefixFilesystem($shopwarePrivateFilesystem, 'plugins/pickware_graphql_api_bundle'))
            ->deleteDirectory(StagedUploadService::FILESYSTEM_DIRECTORY);
        DependencyAwareTableDropper::createForContainer($this->container)->dropTables([
            'pickware_graphql_access_scope',
            'pickware_graphql_api_token',
            'pickware_graphql_api_token_access_scope',
            'pickware_graphql_rate_limit_bucket',
            'pickware_graphql_request_daily_count',
            'pickware_graphql_request_diagnostic_log',
            'pickware_graphql_staged_upload',
        ]);
        BundleMigrationDropper::createForContainer($this->container)->dropMigrationsForBundle(__NAMESPACE__);
    }

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/Resources/config'));
        $loader->load('services.yaml');

        // Register test-only services (e.g. the input-validation acceptance-test access scope). Gated on the
        // ShopwareIntegrationTestPlugin so they exist in the integration and acceptance environments but never in a
        // real customer installation.
        if (in_array(ShopwareIntegrationTestPlugin::class, $container->getParameter('kernel.bundles'), true)) {
            $loader->load('services_test.yaml');
        }
    }

    public function shutdown(): void
    {
        parent::shutdown();

        self::$registered = false;
        self::$migrationsRegistered = false;
    }
}
