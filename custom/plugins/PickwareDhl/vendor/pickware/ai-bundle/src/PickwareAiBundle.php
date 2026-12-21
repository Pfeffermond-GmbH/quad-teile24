<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle;

use Composer\InstalledVersions;
use Pickware\AclBundle\PickwareAclBundle;
use Pickware\AiBundle\AgentEvent\DependencyInjection\AgentTopicListenerCompilerPass;
use Pickware\AiBundle\Installation\PickwareAiBundleInstaller;
use Pickware\AiBundle\Mcp\DependencyInjection\McpSessionCacheCompilerPass;
use Pickware\AiBundle\Mcp\DependencyInjection\PickwareMcpToolLocatorCompilerPass;
use Pickware\AuditLogBundle\PickwareAuditLogBundle;
use Pickware\BundleInstaller\BundleInstaller;
use Pickware\BundleInstaller\BundleRegistration;
use Pickware\BusinessDomainBundle\PickwareBusinessDomainBundle;
use Pickware\DalBundle\PickwareDalBundle;
use Pickware\FeatureFlagBundle\PickwareFeatureFlagBundle;
use Pickware\GraphqlApiBundle\PickwareGraphqlApiBundle;
use Pickware\GraphqlBundle\PickwareGraphqlBundle;
use Pickware\InstallationLibrary\BundleMigrationDropper;
use Pickware\InstallationLibrary\DependencyAwareTableDropper;
use Pickware\LockingBundle\PickwareLockingBundle;
use Pickware\OAuthBundle\PickwareOAuthBundle;
use Pickware\ShopwareExtensionsBundle\PickwareShopwareExtensionsBundle;
use Pickware\ShopwarePlugins\ShopwareIntegrationTestPlugin\ShopwareIntegrationTestPlugin;
use Pickware\UpsellNudgingBundle\PickwareUpsellNudgingBundle;
use Shopware\Core\Framework\Bundle;
use Shopware\Core\Framework\Migration\MigrationSource;
use Shopware\Core\Framework\Plugin\Context\InstallContext;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;
use Shopware\Core\Framework\Struct\Collection;
use Symfony\AI\McpBundle\McpBundle;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

class PickwareAiBundle extends Bundle
{
    public const FEATURE_PACKAGE_NAME = 'PickwareAiBundle';

    /**
     * @var class-string<Bundle>[]
     */
    public const ADDITIONAL_BUNDLES = [
        PickwareAclBundle::class,
        PickwareAuditLogBundle::class,
        PickwareBusinessDomainBundle::class,
        PickwareDalBundle::class,
        PickwareFeatureFlagBundle::class,
        PickwareGraphqlApiBundle::class,
        PickwareGraphqlBundle::class,
        PickwareLockingBundle::class,
        PickwareOAuthBundle::class,
        PickwareShopwareExtensionsBundle::class,
        PickwareUpsellNudgingBundle::class,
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

        // Shopware ships McpBundle itself via config/bundles.php only once the MCP integration lands
        // (Shopware > 6.7.10.1); skip it there to avoid a duplicate kernel entry.
        if (!self::isMcpBundleRegistered($bundleCollection)) {
            // @phpstan-ignore argument.type (McpBundle is a Symfony bundle, not a Shopware bundle)
            $bundleCollection->add(new McpBundle());
        }
    }

    /**
     * @param Collection<Bundle> $bundleCollection
     */
    private static function isMcpBundleRegistered(Collection $bundleCollection): bool
    {
        foreach ($bundleCollection as $bundle) {
            if ($bundle instanceof McpBundle) {
                return true;
            }
        }

        return false;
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

        $containerBuilder->setParameter(
            'pickware_ai.mcp.version',
            InstalledVersions::isInstalled('pickware/ai-bundle') ? (InstalledVersions::getPrettyVersion('pickware/ai-bundle') ?? '0.0.0') : '0.0.0',
        );

        // Priority 30: after Symfony has materialised the `#[McpTool]` autoconfiguration tags (100)
        // and before Shopware's McpToolDiscoveryCompilerPass (20) claims them for its own MCP server.
        $containerBuilder->addCompilerPass(new PickwareMcpToolLocatorCompilerPass(), priority: 30);
        $containerBuilder->addCompilerPass(new McpSessionCacheCompilerPass());

        // Negative priority: the listener can only be tagged once the webhook topic bundle's pass has compiled the
        // catalog, and bundle registration order does not guarantee that on its own.
        $containerBuilder->addCompilerPass(new AgentTopicListenerCompilerPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, -100);

        // Register test-only services (e.g. the acceptance-test guidance provider). Gated on the
        // ShopwareIntegrationTestPlugin so they exist in the integration and acceptance environments but never
        // in a real customer installation.
        if (in_array(ShopwareIntegrationTestPlugin::class, $containerBuilder->getParameter('kernel.bundles'), true)) {
            $loader = new YamlFileLoader($containerBuilder, new FileLocator(__DIR__ . '/Resources/config'));
            $loader->load('services_test.yaml');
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

        PickwareAiBundleInstaller::initFromContainer($this->container)->install($installContext);
    }

    public function onAfterActivate(InstallContext $installContext): void
    {
        PickwareAiBundleInstaller::initFromContainer($this->container)->onAfterActivate($installContext);

        BundleInstaller::createForContainerAndClass($this->container, self::class)
            ->onAfterActivate(self::ADDITIONAL_BUNDLES, $installContext);
    }

    public function uninstall(UninstallContext $uninstallContext): void
    {
        if ($uninstallContext->keepUserData()) {
            return;
        }

        $installer = PickwareAiBundleInstaller::initFromContainer($this->container);
        $installer->removeAgentAclRolesAndIntegrations($uninstallContext);
        DependencyAwareTableDropper::createForContainer($this->container)->dropTables([
            'pickware_ai_inbox_message_context_element',
            'pickware_ai_inbox_message_step',
            'pickware_ai_inbox_message_action',
            'pickware_ai_inbox_message',
            'pickware_ai_agent',
        ]);

        $installer->uninstall($uninstallContext);

        BundleMigrationDropper::createForContainer($this->container)->dropMigrationsForBundle(__NAMESPACE__);
        BundleInstaller::createForContainerAndClass($this->container, self::class)->uninstall($uninstallContext);
    }
}
