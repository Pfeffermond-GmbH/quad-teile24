<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DependencyLoader;

use Composer\Autoload\ClassMapGenerator;
use Symfony\Component\Yaml\Parser;

// phpcs:disable ShopwarePlugins.Functions.NativeJsonMethods

/**
 * @phpstan-type ComposerPackageAutoload array{
 *     classmap?: list<string>,
 *     exclude-from-classmap?: list<string>,
 * }
 * @phpstan-type ComposerExtra array{package-exclusively-with-plugins?: list<string>}
 * @phpstan-type ComposerPackageLinks array<string, string>
 * @phpstan-type ComposerPackage array{
 *      name: string,
 *      version_normalized: string,
 *      autoload?: ComposerPackageAutoload,
 *      extra?: ComposerExtra,
 *      type: string,
 *      require?: ComposerPackageLinks,
 *      replace?: ComposerPackageLinks,
 *      provide?: ComposerPackageLinks
 *  }
 * @phpstan-type InstalledComposerPackage ComposerPackage&array{
 *     version_normalized: string,
 * }
 * @phpstan-type FilteredComposerPackage array{
 *     name: string,
 *     version_normalized: string,
 *     autoload: ComposerPackageAutoload,
 *     type: string,
 *     extra: ComposerExtra
 * }
 * @phpstan-type ReadComposerPackage array{
 *     name: string,
 *     version_normalized: string,
 *     autoload: ComposerPackageAutoload,
 *     type: string,
 *     extra: ComposerExtra,
 *     require: ComposerPackageLinks,
 *     replace: ComposerPackageLinks,
 *     provide: ComposerPackageLinks
 * }
 * @phpstan-type ExcludeList list<string>
 */
class PackagesPhpFile
{
    private string $pluginDir;

    public function __construct(string $pluginDir)
    {
        $this->pluginDir = rtrim($pluginDir, '/') . '/';
    }

    public function save(): void
    {
        $installedPackages = $this->readInstalledPackages();
        /** @var ComposerPackage $plugin */
        $plugin = json_decode(
            file_get_contents($this->pluginDir . 'composer.json'),
            associative: true,
            flags: JSON_THROW_ON_ERROR,
        );
        $packagesToShipWithPlugin = $this->filterPackages($installedPackages, $plugin);
        $packagesToShipWithPlugin = $this->buildClassMaps($packagesToShipWithPlugin);
        $this->generatePackagesPhpForPackages($packagesToShipWithPlugin);
    }

    /**
     * @return list<ReadComposerPackage>
     */
    private function readInstalledPackages(): array
    {
        echo "################################\n";
        echo "## Reading installed packages ##\n";
        echo "################################\n\n";

        $installedJsonPath = $this->pluginDir . 'vendor/composer/installed.json';

        /** @var array{packages: list<InstalledComposerPackage>, dev-package-names?: list<string>} $installed */
        $installed = json_decode(file_get_contents($installedJsonPath), true, 512, JSON_THROW_ON_ERROR);
        $installedPackages = array_map(
            fn(array $package) => [
                'name' => $package['name'],
                'version_normalized' => $package['version_normalized'],
                'autoload' => $package['autoload'] ?? [],
                'type' => $package['type'],
                'extra' => $package['extra'] ?? [],
                'require' => $package['require'] ?? [],
                'replace' => $package['replace'] ?? [],
                'provide' => $package['provide'] ?? [],
            ],
            $installed['packages'],
        );
        $devPackageNames = $installed['dev-package-names'] ?? [];
        // Dev dependencies should not be loaded, as they are only required for unit tests. The dev dependencies of
        // plugins should not pollute the actual Shopware installation with unnecessary packages.
        $installedPackages = array_values(array_filter(
            $installedPackages,
            fn(array $package) => !in_array($package['name'], $devPackageNames, true),
        ));

        printf("%d installed packages found\n\n", count($installedPackages));

        return $installedPackages;
    }

    /**
     * @param list<ReadComposerPackage> $installedPackages
     * @param ComposerPackage $plugin
     * @return list<FilteredComposerPackage>
     */
    private function filterPackages(array $installedPackages, array $plugin): array
    {
        echo "#########################################################\n";
        echo "## Filtering dependencies that are shipped by Shopware ##\n";
        echo "#########################################################\n\n";

        /** @var ExcludeList $dependencyExcludeList */
        $dependencyExcludeList = (new Parser())->parseFile(__DIR__ . '/../Resources/dependency-exclude-list.yaml');
        $namesOfPackagesToShip = $this->getNamesOfPackagesToShip($installedPackages, $plugin, $dependencyExcludeList);
        $packagesToShipWithPlugin = array_values(array_filter(
            $installedPackages,
            fn(array $package) => isset($namesOfPackagesToShip[$package['name']]),
        ));

        echo "The following dependencies will be shipped with this plugin:\n\n";

        foreach ($packagesToShipWithPlugin as $package) {
            printf("    %s: %s\n", $package['name'], $package['version_normalized']);
        }

        printf("\nTotal: %s\n\n", count($packagesToShipWithPlugin));

        return array_map(
            fn(array $package) => [
                'name' => $package['name'],
                'version_normalized' => $package['version_normalized'],
                'autoload' => $package['autoload'],
                'type' => $package['type'],
                'extra' => $package['extra'],
            ],
            $packagesToShipWithPlugin,
        );
    }

    /**
     * Whoever ships a package that is not packaged with the plugin (Shopware or another plugin) also ships its
     * dependencies, so the walk along the require links does not continue through it. The release tooling mirrors this
     * walk for the Pickware packages in tools/release-plugin/src/plugin-packaging.js.
     *
     * @param list<ReadComposerPackage> $installedPackages
     * @param ComposerPackage $plugin
     * @param ExcludeList $dependencyExcludeList
     * @return array<string, true>
     */
    private function getNamesOfPackagesToShip(
        array $installedPackages,
        array $plugin,
        array $dependencyExcludeList,
    ): array {
        $installedPackagesByName = [];
        $installedPackageNamesByLinkTarget = [];
        foreach ($installedPackages as $package) {
            $installedPackagesByName[$package['name']] = $package;
            $linkTargets = [
                $package['name'],
                ...array_keys($package['replace']),
                ...array_keys($package['provide']),
            ];
            foreach ($linkTargets as $linkTarget) {
                $installedPackageNamesByLinkTarget[mb_strtolower($linkTarget)][] = $package['name'];
            }
        }

        $composerPlugins = array_values(array_filter(
            $installedPackages,
            fn(array $package) => mb_strtolower($package['type']) === 'composer-plugin',
        ));
        $namesOfPackagesToShip = array_fill_keys(array_column($composerPlugins, 'name'), true);
        $namesOfVisitedPackages = $namesOfPackagesToShip;
        $packagesToWalk = [
            $plugin,
            ...$composerPlugins,
        ];
        while (count($packagesToWalk) > 0) {
            $package = array_shift($packagesToWalk);
            foreach (array_keys($package['require'] ?? []) as $linkTarget) {
                foreach ($installedPackageNamesByLinkTarget[mb_strtolower($linkTarget)] ?? [] as $dependencyName) {
                    if (isset($namesOfVisitedPackages[$dependencyName])) {
                        continue;
                    }
                    $namesOfVisitedPackages[$dependencyName] = true;
                    $dependency = $installedPackagesByName[$dependencyName];
                    if (!self::isPackagedWithPlugin($dependency, $plugin, $dependencyExcludeList)) {
                        continue;
                    }
                    $namesOfPackagesToShip[$dependencyName] = true;
                    $packagesToWalk[] = $dependency;
                }
            }
        }

        return $namesOfPackagesToShip;
    }

    /**
     * @param ReadComposerPackage $package
     * @param ComposerPackage $plugin
     * @param ExcludeList $dependencyExcludeList
     */
    private static function isPackagedWithPlugin(array $package, array $plugin, array $dependencyExcludeList): bool
    {
        if (mb_strtolower($package['type']) === 'composer-plugin') {
            // Composer plugins have to be shipped always otherwise when Shopware tries to load the plugin
            // package composer will fail with a cryptic error message because it cannot find the plugin.
            return true;
        }

        if (mb_strtolower($package['type']) === 'shopware-platform-plugin') {
            return false;
        }

        if (
            isset($package['extra']['package-exclusively-with-plugins'])
            && !in_array($plugin['name'], $package['extra']['package-exclusively-with-plugins'], true)
        ) {
            return false;
        }

        return !in_array($package['name'], $dependencyExcludeList, true);
    }

    /**
     * @param list<FilteredComposerPackage> $packagesToShipWithPlugin
     */
    private function generatePackagesPhpForPackages(array $packagesToShipWithPlugin): void
    {
        echo "#############################\n";
        echo "## Generating Packages.php ##\n";
        echo "#############################\n\n";

        $packagesPhpFileName = $this->pluginDir . 'Packages.php';

        printf("Destination path: %s\n\n", $packagesPhpFileName);

        $packagesPhpTemplate = <<<PACKAGES_PHP_TEMPLATE
            <?php
            // THIS FILE IS AUTO-GENERATED.
            // Do not modify it, your changes will be lost after the next "composer install/updates" execution.
            // This file contains a list of composer packages that are shipped with this plugin and their autoloader information.
            // This file is explicitly a PHP file (and not JSON or YAML) to make it cacheable for the OpCache.
            return %s;
            PACKAGES_PHP_TEMPLATE;
        $packagesPhpContents = sprintf($packagesPhpTemplate, var_export($packagesToShipWithPlugin, true));
        file_put_contents($packagesPhpFileName, $packagesPhpContents);

        echo "Packages.php has been generated!\n\n";
    }

    /**
     * @param list<FilteredComposerPackage> $packages
     * @return list<FilteredComposerPackage>
     */
    private function buildClassMaps(array $packages): array
    {
        foreach ($packages as &$package) {
            $classMap = $package['autoload']['classmap'] ?? [];
            $excludeFromClassMap = $package['autoload']['exclude-from-classmap'] ?? [];
            if (count($excludeFromClassMap) !== 0) {
                $blacklistRegex = self::convertBlacklistToRegex($excludeFromClassMap);
            } else {
                $blacklistRegex = null;
            }
            $classMaps = [];
            foreach ($classMap as $classMapPath) {
                $dependencyPath = $this->pluginDir . 'vendor/' . $package['name'] . '/';
                $classMap = ClassMapGenerator::createMap($dependencyPath . $classMapPath, $blacklistRegex);
                $classMapWithRelativePaths = $this->convertAbsolutePathsToRelativePaths($classMap, $dependencyPath);
                $classMaps[] = $classMapWithRelativePaths;
            }

            $package['autoload']['classmap'] = array_merge([], ...$classMaps);
            unset($package['autoload']['exclude-from-classmap']);
        }

        return $packages;
    }

    /**
     * Converts an array of glob-like exclude-from-classmap patterns to a single regex string.
     * Mirrors composer's own translation of `**` and `*` so patterns like `**.unit.php` are valid PCRE.
     *
     * @param string[] $blacklist
     */
    private static function convertBlacklistToRegex(array $blacklist): string
    {
        $patterns = array_map(static fn(string $pattern): string => strtr(preg_quote($pattern), ['\\*\\*' => '.+?', '\\*' => '[^/]+?']), $blacklist);

        return '{(' . implode('|', $patterns) . ')}';
    }

    /**
     * @param string[] $paths
     * @return string[]
     */
    private function convertAbsolutePathsToRelativePaths(array $paths, string $basePath): array
    {
        foreach ($paths as &$path) {
            if (mb_strpos($path, $basePath) === 0) {
                $path = mb_substr($path, mb_strlen($basePath));
            }
        }

        return $paths;
    }
}
