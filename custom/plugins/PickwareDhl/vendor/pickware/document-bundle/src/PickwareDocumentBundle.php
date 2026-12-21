<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DocumentBundle;

use Pickware\BundleInstaller\BundleInstaller;
use Pickware\BundleInstaller\BundleRegistration;
use Pickware\BusinessDomainBundle\PickwareBusinessDomainBundle;
use Pickware\DalBundle\PickwareDalBundle;
use Pickware\DocumentBundle\FlowMail\FlowMailAttachmentSource;
use Pickware\DocumentBundle\Installation\DocumentFileSizeMigrator;
use Pickware\DocumentBundle\Preview\DocumentPreviewSource;
use Pickware\DocumentBundle\Preview\ExampleDocumentConfigSource;
use Pickware\DocumentBundle\Retention\DocumentRetentionPolicyProvider;
use Pickware\InstallationLibrary\BundleMigrationDropper;
use Pickware\InstallationLibrary\DependencyAwareTableDropper;
use Pickware\ShopwarePlugins\ShopwareIntegrationTestPlugin\ShopwareIntegrationTestPlugin;
use Pickware\ValidationBundle\PickwareValidationBundle;
use Shopware\Core\Framework\Bundle;
use Shopware\Core\Framework\Migration\MigrationSource;
use Shopware\Core\Framework\Plugin\Context\InstallContext;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;
use Shopware\Core\Framework\Struct\Collection;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\XmlFileLoader;

class PickwareDocumentBundle extends Bundle
{
    /**
     * @var class-string<Bundle>[]
     */
    public const ADDITIONAL_BUNDLES = [
        PickwareBusinessDomainBundle::class,
        PickwareDalBundle::class,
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
        $migrationSource->addDirectory(__DIR__ . '/MigrationOldNamespace', 'Pickware\\ShopwarePlugins\\DocumentBundle\\Migration');

        self::$migrationsRegistered = true;

        foreach (self::ADDITIONAL_BUNDLES as $bundle) {
            $bundle::registerMigrations($migrationSource);
        }
    }

    public function install(InstallContext $installContext): void
    {
        BundleInstaller::createForContainerAndClass($this->container, self::class)
            ->install(self::ADDITIONAL_BUNDLES, $installContext);
    }

    public function onAfterActivate(InstallContext $activateContext): void
    {
        $documentFileSizeMigrator = $this->container->get(DocumentFileSizeMigrator::class);
        $documentFileSizeMigrator->migrateFileSize();

        BundleInstaller::createForContainerAndClass($this->container, self::class)
            ->onAfterActivate(self::ADDITIONAL_BUNDLES, $activateContext);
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

        // Bundles that own a document type of their own register their preview source by implementing the interface.
        $containerBuilder->registerForAutoconfiguration(DocumentPreviewSource::class)
            ->addTag(DocumentPreviewSource::SERVICE_TAG);

        // The same for the settings a preview of their document type needs but has no dialog to ask for.
        $containerBuilder->registerForAutoconfiguration(ExampleDocumentConfigSource::class)
            ->addTag(ExampleDocumentConfigSource::SERVICE_TAG);

        $containerBuilder->registerForAutoconfiguration(FlowMailAttachmentSource::class)
            ->addTag(FlowMailAttachmentSource::SERVICE_TAG);

        $containerBuilder->registerForAutoconfiguration(DocumentRetentionPolicyProvider::class)
            ->addTag(DocumentRetentionPolicyProvider::SERVICE_TAG);

        // Register test services. Should never be loaded in production.
        if (in_array(ShopwareIntegrationTestPlugin::class, $containerBuilder->getParameter('kernel.bundles'), true)) {
            $loader = new XmlFileLoader($containerBuilder, new FileLocator(__DIR__));
            $loader->load('../test/TestEntityCreation/DependencyInjection/service.xml');
            $loader->load('../test/DummyDocumentType/DependencyInjection/service.xml');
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

    public function uninstall(UninstallContext $uninstallContext): void
    {
        if ($uninstallContext->keepUserData()) {
            return;
        }

        DependencyAwareTableDropper::createForContainer($this->container)->dropTables([
            'pickware_document',
            'pickware_document_type',
        ]);

        BundleMigrationDropper::createForContainer($this->container)
            ->dropMigrationsForBundle(__NAMESPACE__)
            ->dropMigrationsForBundle('Pickware\\ShopwarePlugins\\DocumentBundle');

        BundleInstaller::createForContainerAndClass($this->container, self::class)->uninstall($uninstallContext);
    }
}
