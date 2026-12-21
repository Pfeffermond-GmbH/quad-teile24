<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\InstallationLibrary;

use League\Flysystem\Config;
use League\Flysystem\FilesystemOperator;
use League\Flysystem\StorageAttributes;
use League\Flysystem\Visibility;
use Shopware\Core\Framework\Plugin\Util\AssetService;
use Symfony\Component\HttpKernel\Bundle\BundleInterface;

/**
 * Wraps the original asset service but adds a workaround for this bug: https://github.com/shopware/shopware/pull/1607
 *
 * Shopware's AssetService copies the Javascript of bundles to a directory that has the postfix "bundle" removed.
 * E.g. the Javascript for the ShippingBundle is copied to public/bundles/pickwareshipping instead of
 * public/bundles/pickwareshippingbundle. This Service wraps the original service but also create a copy of the asset
 * directory with the correct name. So in this example public/bundles/pickwareshipping is copied to
 * public/bundles/pickwareshippingbundle
 */
class BundleSupportingAssetService
{
    private const ADDITIONAL_BUNDLES_CONSTANT_NAME = 'ADDITIONAL_BUNDLES';

    public function __construct(
        private readonly AssetService $assetService,
        private readonly FilesystemOperator $assetFileSystem,
    ) {}

    public function copyAssetsFromBundle(string $bundleName): self
    {
        $this->assetService->copyAssetsFromBundle($bundleName);
        $this->copyAssetsToFullBundleNameDirectory($bundleName);

        return $this;
    }

    private function copyAssetsToFullBundleNameDirectory(string $bundleName): void
    {
        $lowerCaseBundleName = mb_strtolower($bundleName);
        if (str_ends_with($lowerCaseBundleName, 'bundle')) {
            $sourcePath = 'bundles/' . mb_substr($lowerCaseBundleName, 0, -6);
            // Bundles without public assets are never copied by the wrapped AssetService, so the source directory
            // does not exist. Skip them instead of creating an empty target directory.
            if ($this->assetFileSystem->directoryExists($sourcePath)) {
                $destinationPath = 'bundles/' . $lowerCaseBundleName;
                $this->copyDirectoryRecursive($sourcePath, $destinationPath);
            }
        }
    }

    /**
     * Copies the assets of all given bundles and every bundle they pull in transitively via their ADDITIONAL_BUNDLES
     * constant. This is the same bundle graph that is registered, installed and migrated for a plugin, so the set of
     * bundles whose assets get copied can never drift from the set of bundles a plugin actually ships. The constant
     * is read directly rather than by calling the bundles' static register() method, because register() is idempotent
     * for the lifetime of a booted kernel and would not yield any bundles when called again at this point.
     *
     * @param class-string[] $rootBundleClassNames
     */
    public function copyAssetsFromBundles(array $rootBundleClassNames): self
    {
        $bundleClassNames = [];
        foreach ($rootBundleClassNames as $rootBundleClassName) {
            $this->collectBundleClassNamesRecursively($rootBundleClassName, $bundleClassNames);
        }

        // The bundles are not registered in the kernel while a required plugin is too old, so they are not looked up by name.
        foreach ($bundleClassNames as $bundleClassName) {
            /** @var BundleInterface $bundle */
            $bundle = $bundleClassName::getInstance();
            $this->assetService->copyAssets($bundle);
            $this->copyAssetsToFullBundleNameDirectory($bundle->getName());
        }

        return $this;
    }

    /**
     * @param class-string $bundleClassName
     * @param array<class-string, class-string> $collectedBundleClassNames
     */
    private function collectBundleClassNamesRecursively(string $bundleClassName, array &$collectedBundleClassNames): void
    {
        if (isset($collectedBundleClassNames[$bundleClassName])) {
            return;
        }
        $collectedBundleClassNames[$bundleClassName] = $bundleClassName;

        $additionalBundlesConstantName = $bundleClassName . '::' . self::ADDITIONAL_BUNDLES_CONSTANT_NAME;
        if (!defined($additionalBundlesConstantName)) {
            return;
        }

        /** @var class-string[] $additionalBundleClassNames */
        $additionalBundleClassNames = constant($additionalBundlesConstantName);
        foreach ($additionalBundleClassNames as $additionalBundleClassName) {
            $this->collectBundleClassNamesRecursively($additionalBundleClassName, $collectedBundleClassNames);
        }
    }

    private function copyDirectoryRecursive(string $originDir, string $targetDir): void
    {
        $this->assetFileSystem->createDirectory($targetDir);

        $contents = $this->assetFileSystem->listContents($originDir);
        foreach ($contents as $fileNode) {
            if ($fileNode->type() === StorageAttributes::TYPE_DIRECTORY) {
                $this->copyDirectoryRecursive($originDir . '/' . basename($fileNode->path()), $targetDir . '/' . basename($fileNode->path()));
            } else {
                $this->assetFileSystem->copy($fileNode->path(), $targetDir . '/' . basename($fileNode->path()), [
                    Config::OPTION_VISIBILITY => Visibility::PUBLIC,
                ]);
            }
        }
    }
}
