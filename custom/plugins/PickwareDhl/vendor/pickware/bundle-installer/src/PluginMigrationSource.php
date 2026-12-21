<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\BundleInstaller;

use Shopware\Core\Framework\Migration\MigrationSource;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Shopware registers a migration source named after a plugin only for the plugin's own migration directory, so
 * `database:migrate-destructive <PluginName>` never ran the destructive migrations of the bundles a plugin ships. The
 * directories are collected from the bundles directly because `registerMigrations()` of a bundle only registers once
 * per process, which would leave the migration source of the plugin update in the same process empty.
 */
class PluginMigrationSource
{
    /**
     * @param class-string[] $bundleClassNames
     */
    public static function register(ContainerBuilder $containerBuilder, string $pluginName, array $bundleClassNames): void
    {
        $directories = [];
        foreach (self::collectBundleClassNames($bundleClassNames, []) as $bundleClassName) {
            $bundle = $bundleClassName::getInstance();
            if (is_dir($bundle->getMigrationPath())) {
                $directories[$bundle->getMigrationPath()] = $bundle->getMigrationNamespace();
            }
        }

        $serviceId = MigrationSource::class . '_' . $pluginName;
        if ($containerBuilder->hasDefinition($serviceId)) {
            $definition = $containerBuilder->getDefinition($serviceId);
            $definition->replaceArgument(1, [
                ...$definition->getArgument(1),
                ...$directories,
            ]);

            return;
        }

        $containerBuilder->register($serviceId, MigrationSource::class)
            ->addArgument($pluginName)
            ->addArgument($directories)
            ->addTag('shopware.migration_source');
    }

    /**
     * @param class-string[] $bundleClassNames
     * @param class-string[] $collectedBundleClassNames
     * @return class-string[]
     */
    private static function collectBundleClassNames(array $bundleClassNames, array $collectedBundleClassNames): array
    {
        foreach ($bundleClassNames as $bundleClassName) {
            if (in_array($bundleClassName, $collectedBundleClassNames, true)) {
                continue;
            }
            $collectedBundleClassNames[] = $bundleClassName;

            $additionalBundlesConstant = $bundleClassName . '::ADDITIONAL_BUNDLES';
            if (defined($additionalBundlesConstant)) {
                $collectedBundleClassNames = self::collectBundleClassNames(
                    constant($additionalBundlesConstant),
                    $collectedBundleClassNames,
                );
            }
        }

        return $collectedBundleClassNames;
    }
}
