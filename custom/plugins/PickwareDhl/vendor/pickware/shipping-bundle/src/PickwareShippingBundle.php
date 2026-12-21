<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle;

use Pickware\AiBundle\PickwareAiBundle;
use Pickware\ApiErrorHandlingBundle\PickwareApiErrorHandlingBundle;
use Pickware\ApiVersioningBundle\PickwareApiVersioningBundle;
use Pickware\BundleInstaller\BundleInstaller;
use Pickware\BundleInstaller\BundleRegistration;
use Pickware\BusinessDomainBundle\PickwareBusinessDomainBundle;
use Pickware\DalBundle\PickwareDalBundle;
use Pickware\DocumentBundle\PickwareDocumentBundle;
use Pickware\FeatureFlagBundle\PickwareFeatureFlagBundle;
use Pickware\GraphqlBundle\PickwareGraphqlBundle;
use Pickware\HelpcenterBundle\PickwareHelpcenterBundle;
use Pickware\InstallationLibrary\BundleMigrationDropper;
use Pickware\InstallationLibrary\DependencyAwareTableDropper;
use Pickware\MoneyBundle\PickwareMoneyBundle;
use Pickware\ShippingBundle\Carrier\CarrierAdapterRegistryCompilerPass;
use Pickware\ShippingBundle\Installation\PickwareShippingBundleInstaller;
use Pickware\ShopwareExtensionsBundle\PickwareShopwareExtensionsBundle;
use Pickware\ShopwarePlugins\ShopwareIntegrationTestPlugin\ShopwareIntegrationTestPlugin;
use Pickware\UpsellNudgingBundle\PickwareUpsellNudgingBundle;
use Pickware\ValidationBundle\PickwareValidationBundle;
use Shopware\Core\Framework\Bundle;
use Shopware\Core\Framework\Migration\MigrationSource;
use Shopware\Core\Framework\Plugin\Context\InstallContext;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;
use Shopware\Core\Framework\Struct\Collection;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\XmlFileLoader;

class PickwareShippingBundle extends Bundle
{
    public const FEATURE_PACKAGE_NAME = 'PickwareShippingBundle';

    /**
     * @var class-string<Bundle>[]
     */
    public const ADDITIONAL_BUNDLES = [
        PickwareAiBundle::class,
        PickwareApiErrorHandlingBundle::class,
        PickwareApiVersioningBundle::class,
        PickwareBusinessDomainBundle::class,
        PickwareDalBundle::class,
        PickwareDocumentBundle::class,
        PickwareFeatureFlagBundle::class,
        PickwareGraphqlBundle::class,
        PickwareHelpcenterBundle::class,
        PickwareMoneyBundle::class,
        PickwareShopwareExtensionsBundle::class,
        PickwareUpsellNudgingBundle::class,
        PickwareValidationBundle::class,
    ];

    /** @deprecated tag:next-major Keep for backwards compatibility with older shipping adapter bundles/plugins */
    public const DOCUMENT_TYPE_TECHNICAL_NAME_STAMP = 'stamp';

    /** @deprecated tag:next-major Keep for backwards compatibility with older shipping adapter bundles/plugins */
    public const DOCUMENT_TYPE_TECHNICAL_NAME_CUSTOMS_DECLARATION_CN23 = 'customs_declaration_cn23';

    /** @deprecated tag:next-major Keep for backwards compatibility with older shipping adapter bundles/plugins */
    public const DOCUMENT_TYPE_TECHNICAL_NAME_COMMERCIAL_INVOICE = 'commercial_invoice';

    /** @deprecated tag:next-major Keep for backwards compatibility with older shipping adapter bundles/plugins */
    public const DOCUMENT_TYPE_TECHNICAL_NAME_SHIPPING_LABEL = 'shipping_label';

    /** @deprecated tag:next-major Keep for backwards compatibility with older shipping adapter bundles/plugins */
    public const DOCUMENT_TYPE_TECHNICAL_NAME_RETURN_LABEL = 'return_label';

    /** @deprecated tag:next-major Keep for backwards compatibility with older shipping adapter bundles/plugins */
    public const DOCUMENT_TYPE_TECHNICAL_NAME_WAYBILL = 'waybill';

    /** @deprecated tag:next-major Keep for backwards compatibility with older shipping adapter bundles/plugins */
    public const DOCUMENT_TYPE_TECHNICAL_NAME_OTHER = 'other';

    private static ?PickwareShippingBundle $instance = null;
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

    public function build(ContainerBuilder $containerBuilder): void
    {
        parent::build($containerBuilder);

        $containerBuilder->addCompilerPass(new CarrierAdapterRegistryCompilerPass());

        // Register test services. Should never be loaded in production.
        /** @var array<string, class-string> $registeredBundles */
        $registeredBundles = $containerBuilder->getParameter('kernel.bundles');
        if (in_array(ShopwareIntegrationTestPlugin::class, $registeredBundles, true)) {
            $loader = new XmlFileLoader($containerBuilder, new FileLocator(__DIR__));
            $loader->load('../test/TestEntityCreation/DependencyInjection/service.xml');
            $loader->load('../test/DummyCarrier/DependencyInjection/service.xml');
            $loader->load('../test/AddressCorrection/DependencyInjection/service.xml');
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
        PickwareShippingBundleInstaller::createFromContainer($this->container)->onAfterActivate($installContext);

        BundleInstaller::createForContainerAndClass($this->container, self::class)
            ->onAfterActivate(self::ADDITIONAL_BUNDLES, $installContext);
    }

    public function uninstall(UninstallContext $uninstallContext): void
    {
        if ($uninstallContext->keepUserData()) {
            return;
        }

        PickwareShippingBundleInstaller::createFromContainer($this->container)->uninstall($uninstallContext->getContext());

        DependencyAwareTableDropper::createForContainer($this->container)->dropTables([
            'pickware_shipping_carrier',
            'pickware_shipping_carrier_configuration',
            'pickware_shipping_country_specific_tariff_number',
            'pickware_shipping_customer_customs_identification_number',
            'pickware_shipping_customs_identification_number',
            'pickware_shipping_document_shipment_mapping',
            'pickware_shipping_document_tracking_code_mapping',
            'pickware_shipping_end_of_day_report',
            'pickware_shipping_end_of_day_report_document',
            'pickware_shipping_order_address_check',
            'pickware_shipping_order_address_customs_identification_number',
            'pickware_shipping_order_return_tracking_code',
            'pickware_shipping_sales_channel_api_context',
            'pickware_shipping_sender_customs_identification_number',
            'pickware_shipping_shipment',
            'pickware_shipping_shipment_order_mapping',
            'pickware_shipping_shipping_method_config',
            'pickware_shipping_shipping_method_customs_identification_number',
            'pickware_shipping_tracking_code',
        ]);

        BundleMigrationDropper::createForContainer($this->container)->dropMigrationsForBundle(__NAMESPACE__);
        BundleInstaller::createForContainerAndClass($this->container, self::class)->uninstall($uninstallContext);
    }
}
