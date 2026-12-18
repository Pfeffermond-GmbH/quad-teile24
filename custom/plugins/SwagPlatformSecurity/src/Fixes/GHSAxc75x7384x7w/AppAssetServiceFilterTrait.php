<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAxc75x7384x7w;

use League\Flysystem\FilesystemOperator;
use League\Flysystem\UnableToReadFile;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Shopware\Core\Framework\Adapter\Cache\CacheInvalidator;
use Shopware\Core\Framework\App\Source\SourceResolver;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Filesystem\Filesystem as SymfonyFilesystem;
use Symfony\Component\Filesystem\Path;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Shared filtering implementation for AssetService subclasses across Shopware 6.7 versions.
 *
 * @internal
 */
trait AppAssetServiceFilterTrait
{
    private ?AppAssetFileFilter $appAssetFileFilter = null;

    private ?SourceResolver $appAssetSourceResolver = null;

    private ?FilesystemOperator $appPublicFilesystem = null;

    private ?FilesystemOperator $appPrivateFilesystem = null;

    private ?CacheInvalidator $appCacheInvalidator = null;

    private LoggerInterface $appAssetLogger;

    private ?ParameterBagInterface $appParameterBag = null;

    public function setAppAssetFilterDependencies(
        AppAssetFileFilter $appAssetFileFilter,
        SourceResolver $sourceResolver,
        FilesystemOperator $assetFilesystem,
        FilesystemOperator $privateFilesystem,
        CacheInvalidator $cacheInvalidator,
        LoggerInterface $logger = new NullLogger(),
        ?ParameterBagInterface $parameterBag = null,
    ): void {
        $this->appAssetFileFilter = $appAssetFileFilter;
        $this->appAssetSourceResolver = $sourceResolver;
        $this->appPublicFilesystem = $assetFilesystem;
        $this->appPrivateFilesystem = $privateFilesystem;
        $this->appCacheInvalidator = $cacheInvalidator;
        $this->appAssetLogger = $logger;
        $this->appParameterBag = $parameterBag;
    }

    public function copyAssetsFromApp(string $appName, string $appPath, bool $force = false): void
    {
        if (
            $this->appAssetFileFilter === null
            || $this->appAssetSourceResolver === null
            || $this->appPublicFilesystem === null
            || $this->appPrivateFilesystem === null
            || $this->appCacheInvalidator === null
        ) {
            parent::copyAssetsFromApp($appName, $appPath, $force);

            return;
        }

        $fs = $this->appAssetSourceResolver->filesystemForAppName($appName);
        $publicDirectory = $fs->path('Resources/public');

        if (!$fs->has('Resources/public') || !\is_dir($publicDirectory)) {
            $this->removeObsoleteAppAssets($appName);

            return;
        }

        $files = Finder::create()
            ->ignoreDotFiles(false)
            ->files()
            ->in($publicDirectory);

        /** @var list<SplFileInfo> $allowedFiles */
        $allowedFiles = [];
        $hasUnsafeFiles = false;

        foreach ($files as $file) {
            $relativePathname = $file->getRelativePathname();
            if (!$this->appAssetFileFilter->isPublishable($relativePathname)) {
                $this->appAssetLogger->warning('Skipped unsafe public app asset.', [
                    'app' => $appName,
                    'path' => $relativePathname,
                ]);
                $hasUnsafeFiles = true;

                continue;
            }

            $allowedFiles[] = $file;
        }

        if (!$hasUnsafeFiles) {
            parent::copyAssetsFromApp($appName, $appPath, $force);

            return;
        }

        $io = new SymfonyFilesystem();
        $stagingDir = sys_get_temp_dir() . '/swag-app-public-' . bin2hex(random_bytes(8));

        try {
            $stagedPublicDir = Path::join($stagingDir, 'Resources/public');
            $io->mkdir($stagedPublicDir);

            foreach ($allowedFiles as $file) {
                $normalizedRelativePath = str_replace('\\', '/', $file->getRelativePathname());
                $targetPath = Path::join($stagedPublicDir, $normalizedRelativePath);
                if (
                    \in_array('..', explode('/', $normalizedRelativePath), true)
                    || !Path::isBasePath($stagedPublicDir, $targetPath)
                ) {
                    $this->appAssetLogger->warning('Skipped unsafe public app asset.', [
                        'app' => $appName,
                        'path' => $file->getRelativePathname(),
                    ]);

                    continue;
                }

                $io->copy($file->getPathname(), $targetPath, true);
            }

            $this->copyAssets(new FilteredAppBundle($appName, $stagingDir), $force);
        } finally {
            $io->remove($stagingDir);
        }
    }

    private function removeObsoleteAppAssets(string $appName): void
    {
        if (
            $this->appPublicFilesystem === null
            || $this->appPrivateFilesystem === null
            || $this->appCacheInvalidator === null
        ) {
            return;
        }

        $appKey = mb_strtolower($appName);
        $targetDirectory = $this->getAppTargetDirectory($appName);
        $hadPublishedAssets = $this->appPublicFilesystem->has($targetDirectory);

        if (!$hadPublishedAssets && !$this->areAppAssetsStoredLocally()) {
            try {
                $manifest = json_decode($this->appPrivateFilesystem->read('asset-manifest.json'), true, flags: \JSON_THROW_ON_ERROR);
                $hadPublishedAssets = \is_array($manifest) && \array_key_exists($appKey, $manifest);
            } catch (UnableToReadFile) {
                // No manifest, or the private filesystem cannot be reached: nothing to clean up from it.
            } catch (\Throwable $e) {
                $this->appAssetLogger->warning('Skipped the lookup of previously published app assets, because the asset manifest could not be read.', [
                    'app' => $appName,
                    'exception' => $e,
                ]);
            }
        }

        if (!$hadPublishedAssets) {
            return;
        }

        $this->removeAssets($appName);
        $this->appCacheInvalidator->invalidate(['asset-metaData'], true);
    }

    private function areAppAssetsStoredLocally(): bool
    {
        return $this->appParameterBag !== null
            && $this->appParameterBag->has('shopware.filesystem.asset.type')
            && $this->appParameterBag->get('shopware.filesystem.asset.type') === 'local';
    }

    private function getAppTargetDirectory(string $name): string
    {
        $assetDir = (string) preg_replace('/bundle$/D', '', mb_strtolower($name));

        return Path::join('bundles', $assetDir);
    }
}
