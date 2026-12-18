<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAxc75x7384x7w;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Log\Package;
use Shopware\Storefront\Theme\StorefrontPluginConfiguration\StorefrontPluginConfiguration;
use Shopware\Storefront\Theme\StorefrontPluginConfiguration\StorefrontPluginConfigurationCollection;
use Shopware\Storefront\Theme\ThemeCompiler;
use Shopware\Storefront\Theme\ThemeFilesystemResolver;
use Symfony\Component\Filesystem\Filesystem as SymfonyFilesystem;
use Symfony\Component\Filesystem\Path;
use Symfony\Component\Finder\Exception\DirectoryNotFoundException;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Filters unsafe app script and theme assets and enforces app directory containment
 * before delegating compilation to the native ThemeCompiler.
 *
 * @internal
 */
#[Package('framework')]
class PatchedThemeCompiler extends ThemeCompiler
{
    private ?AppAssetFileFilter $appAssetFileFilter = null;

    private ?ThemeFilesystemResolver $appThemeFilesystemResolver = null;

    private LoggerInterface $appThemeLogger;

    public function setAppAssetFilterDependencies(
        AppAssetFileFilter $appAssetFileFilter,
        ThemeFilesystemResolver $themeFilesystemResolver,
        LoggerInterface $logger = new NullLogger(),
    ): void {
        $this->appAssetFileFilter = $appAssetFileFilter;
        $this->appThemeFilesystemResolver = $themeFilesystemResolver;
        $this->appThemeLogger = $logger;
    }

    public function compileTheme(
        string $salesChannelId,
        string $themeId,
        StorefrontPluginConfiguration $themeConfig,
        StorefrontPluginConfigurationCollection $configurationCollection,
        bool $withAssets,
        Context $context
    ): void {
        if ($this->appAssetFileFilter === null || $this->appThemeFilesystemResolver === null) {
            parent::compileTheme($salesChannelId, $themeId, $themeConfig, $configurationCollection, $withAssets, $context);

            return;
        }

        $clonedThemeConfig = clone $themeConfig;
        $clonedCollection = clone $configurationCollection;

        $io = new SymfonyFilesystem();
        $stagingRoot = null;
        $stagingCounter = 0;

        try {
            $this->sanitizeScriptConfigs($clonedCollection, $io, $stagingRoot, $stagingCounter);

            if ($withAssets) {
                $visited = [];
                $this->sanitizeAssetGraph($clonedThemeConfig, $clonedCollection, $visited, $io, $stagingRoot, $stagingCounter);
            }

            parent::compileTheme($salesChannelId, $themeId, $clonedThemeConfig, $clonedCollection, $withAssets, $context);
        } finally {
            if ($stagingRoot !== null) {
                $io->remove($stagingRoot);
            }
        }
    }

    private function sanitizeScriptConfigs(
        StorefrontPluginConfigurationCollection $collection,
        SymfonyFilesystem $io,
        ?string &$stagingRoot,
        int &$stagingCounter,
    ): void {
        $filter = $this->appAssetFileFilter;
        $resolver = $this->appThemeFilesystemResolver;
        if ($filter === null || $resolver === null) {
            return;
        }

        foreach ($collection as $config) {
            if ($config->getScriptFiles()->count() === 0) {
                continue;
            }

            if (!$this->isAppConfiguration($config, $collection)) {
                continue;
            }

            $folderName = $config->getAssetName();
            $scriptRelativePath = 'Resources/app/storefront/dist/storefront';
            if ($folderName !== 'storefront') {
                $scriptRelativePath .= '/js/' . $folderName;
            }

            $this->ensureAppProvenanceExtension($config);
            $fs = $resolver->getFilesystemForStorefrontConfig($config);

            if (!$fs->has($scriptRelativePath)) {
                continue;
            }

            $realScriptDir = $fs->realpath($scriptRelativePath);
            if (!\is_dir($realScriptDir)) {
                continue;
            }

            try {
                $finder = (new Finder())->files()->followLinks()->in($realScriptDir)->exclude('js');
            } catch (DirectoryNotFoundException) {
                continue;
            }

            /** @var list<SplFileInfo> $allowedFiles */
            $allowedFiles = [];
            $hasUnsafeFiles = false;

            foreach ($finder as $file) {
                if (!$filter->isPublishable($file->getRelativePathname())) {
                    $this->appThemeLogger->warning('Skipped unsafe app theme script asset.', [
                        'app' => $config->getTechnicalName(),
                        'path' => $file->getPathname(),
                    ]);
                    $hasUnsafeFiles = true;

                    continue;
                }

                $allowedFiles[] = $file;
            }

            if (!$hasUnsafeFiles) {
                continue;
            }

            $stagingRoot ??= $this->createStagingRoot();
            $stagedScriptDir = Path::join($stagingRoot, 'scripts', (string) $stagingCounter++);
            $io->mkdir($stagedScriptDir);

            foreach ($allowedFiles as $file) {
                $normalizedRelativePath = str_replace('\\', '/', $file->getRelativePathname());
                $targetPath = Path::join($stagedScriptDir, $normalizedRelativePath);
                if (
                    \in_array('..', explode('/', $normalizedRelativePath), true)
                    || !Path::isBasePath($stagedScriptDir, $targetPath)
                ) {
                    $this->appThemeLogger->warning('Skipped unsafe app theme script asset.', [
                        'app' => $config->getTechnicalName(),
                        'path' => $file->getPathname(),
                    ]);

                    continue;
                }

                $io->copy($file->getPathname(), $targetPath, true);
            }

            $config->addExtension(
                AppProvenanceExtension::NAME,
                new AppProvenanceExtension(new StagedScriptFilesystem($fs, $scriptRelativePath, $stagedScriptDir)),
            );
        }
    }

    /**
     * @param array<int, true> $visited
     */
    private function sanitizeAssetGraph(
        StorefrontPluginConfiguration $config,
        StorefrontPluginConfigurationCollection $collection,
        array &$visited,
        SymfonyFilesystem $io,
        ?string &$stagingRoot,
        int &$stagingCounter,
    ): void {
        $objectId = spl_object_id($config);
        if (isset($visited[$objectId])) {
            return;
        }
        $visited[$objectId] = true;

        $assetPaths = $config->getAssetPaths();
        if ($assetPaths === []) {
            return;
        }

        $filter = $this->appAssetFileFilter;
        $resolver = $this->appThemeFilesystemResolver;
        if ($filter === null || $resolver === null) {
            return;
        }

        $isApp = $this->isAppConfiguration($config, $collection);
        if ($isApp) {
            $this->ensureAppProvenanceExtension($config);
        }

        $fs = $isApp ? $resolver->getFilesystemForStorefrontConfig($config) : null;
        $sanitizedPaths = [];

        foreach ($assetPaths as $asset) {
            if (mb_strpos((string) $asset, '@') === 0) {
                $referencedName = mb_substr((string) $asset, 1);
                $referencedConfig = $collection->getByTechnicalName($referencedName);
                if ($referencedConfig !== null) {
                    $this->sanitizeAssetGraph($referencedConfig, $collection, $visited, $io, $stagingRoot, $stagingCounter);
                }

                $sanitizedPaths[] = $asset;

                continue;
            }

            if (!$isApp || $fs === null) {
                $sanitizedPaths[] = $asset;

                continue;
            }

            $resolved = (string) $asset;
            if ($resolved !== '' && $resolved[0] !== '/' && $fs->has('Resources', $resolved)) {
                $resolved = $fs->path('Resources', $resolved);
            }

            // Legacy theme dumps store absolute paths, which must still point into the app.
            if (!Path::isBasePath($fs->location, $resolved)) {
                $this->appThemeLogger->warning('Skipped app theme asset directory outside the app.', [
                    'app' => $config->getTechnicalName(),
                    'path' => $resolved,
                ]);

                continue;
            }

            if (!\is_dir($resolved)) {
                $sanitizedPaths[] = $asset;

                continue;
            }

            $files = (new Finder())->files()->in($resolved);

            /** @var list<SplFileInfo> $allowedFiles */
            $allowedFiles = [];
            $hasUnsafeFiles = false;

            foreach ($files as $file) {
                $relativePathname = $file->getRelativePathname();
                if (!$filter->isPublishable($relativePathname)) {
                    $this->appThemeLogger->warning('Skipped unsafe app theme asset.', [
                        'app' => $config->getTechnicalName(),
                        'path' => Path::join(basename($resolved), $relativePathname),
                    ]);
                    $hasUnsafeFiles = true;

                    continue;
                }

                $allowedFiles[] = $file;
            }

            if (!$hasUnsafeFiles) {
                $sanitizedPaths[] = $asset;

                continue;
            }

            $stagingRoot ??= $this->createStagingRoot();
            $stagedAssetDir = Path::join($stagingRoot, 'assets', (string) $stagingCounter++, basename($resolved));
            $io->mkdir($stagedAssetDir);

            foreach ($allowedFiles as $file) {
                $normalizedRelativePath = str_replace('\\', '/', $file->getRelativePathname());
                $targetPath = Path::join($stagedAssetDir, $normalizedRelativePath);
                if (
                    \in_array('..', explode('/', $normalizedRelativePath), true)
                    || !Path::isBasePath($stagedAssetDir, $targetPath)
                ) {
                    $this->appThemeLogger->warning('Skipped unsafe app theme asset.', [
                        'app' => $config->getTechnicalName(),
                        'path' => Path::join(basename($resolved), $file->getRelativePathname()),
                    ]);

                    continue;
                }

                $io->copy($file->getPathname(), $targetPath, true);
            }

            $sanitizedPaths[] = $stagedAssetDir;
        }

        if ($isApp) {
            $config->setAssetPaths($sanitizedPaths);
        }
    }

    private function isAppConfiguration(
        StorefrontPluginConfiguration $config,
        StorefrontPluginConfigurationCollection $collection,
    ): bool {
        if ($config->getExtension(AppProvenanceExtension::NAME) instanceof AppProvenanceExtension) {
            return true;
        }

        $current = $collection->getByTechnicalName($config->getTechnicalName());
        if ($current !== null && $current->getExtension(AppProvenanceExtension::NAME) instanceof AppProvenanceExtension) {
            return true;
        }

        if ($this->appThemeFilesystemResolver instanceof PatchedThemeFilesystemResolver) {
            return $this->appThemeFilesystemResolver->isApp($config)
                || ($current !== null && $this->appThemeFilesystemResolver->isApp($current));
        }

        return false;
    }

    private function ensureAppProvenanceExtension(StorefrontPluginConfiguration $config): void
    {
        if (!$config->getExtension(AppProvenanceExtension::NAME) instanceof AppProvenanceExtension) {
            $config->addExtension(AppProvenanceExtension::NAME, new AppProvenanceExtension());
        }
    }

    private function createStagingRoot(): string
    {
        return sys_get_temp_dir() . '/swag-app-theme-' . bin2hex(random_bytes(8));
    }
}
