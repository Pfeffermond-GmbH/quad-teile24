<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSA8ww6g4h3jmqr;

use Composer\InstalledVersions;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\DBAL\Exception\TableNotFoundException;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Adapter\AdapterException;
use Shopware\Core\Framework\App\ActiveAppsLoader;
use Shopware\Core\Framework\App\Source\SourceResolver;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Plugin\KernelPluginLoader\KernelPluginLoader;
use Shopware\Core\Installer\Installer;
use Symfony\Component\Finder\Finder;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * @internal
 */
#[Package('framework')]
class AppAssetDirectoryGuard
{
    /**
     * MySQL errors of a server that cannot be reached and of a database that does not exist.
     */
    private const MISSING_DATABASE_ERROR_CODES = [1008, 1049, 2002, 2005, 2054];

    public function __construct(
        private readonly KernelInterface $kernel,
        private readonly KernelPluginLoader $pluginLoader,
        private readonly Connection $connection,
        private readonly SourceResolver $sourceResolver,
        private readonly LoggerInterface $logger,
        private readonly ActiveAppsLoader $activeAppsLoader,
        private readonly string $pluginDir,
        private readonly string $projectDir,
    ) {
    }

    public function validateApp(string $appName): void
    {
        $assetDirectory = $this->getAssetDirectory($appName);

        if ($assetDirectory === null) {
            throw new AdapterException(
                Response::HTTP_BAD_REQUEST,
                'FRAMEWORK__INVALID_ASSET_DIRECTORY',
                'The name "{{ name }}" does not resolve to an asset directory of its own.',
                ['name' => $appName]
            );
        }

        $owner = $this->findBundleOwner($assetDirectory) ?? $this->findExtensionOwner($assetDirectory, $appName);

        if ($owner !== null) {
            throw new AdapterException(
                Response::HTTP_BAD_REQUEST,
                'FRAMEWORK__ASSET_DIRECTORY_IN_USE',
                'The app "{{ appName }}" cannot publish its assets, because its asset directory belongs to "{{ bundleName }}".',
                ['appName' => $appName, 'bundleName' => $owner]
            );
        }

        $fs = $this->sourceResolver->filesystemForAppName($appName);

        if (!$fs->has('Resources/public')) {
            return;
        }

        $publicDirectory = $fs->path('Resources/public');

        if (!is_dir($publicDirectory)) {
            return;
        }

        $files = Finder::create()->ignoreDotFiles(false)->files()->in($publicDirectory);

        foreach ($files as $file) {
            $relativePath = $file->getRelativePathname();

            if (!$this->isInsideAssetDirectory($relativePath)) {
                throw new AdapterException(
                    Response::HTTP_BAD_REQUEST,
                    'FRAMEWORK__INVALID_ASSET_PATH',
                    'The asset "{{ path }}" lies outside of its asset directory "{{ directory }}".',
                    ['directory' => 'bundles/' . $assetDirectory, 'path' => $relativePath]
                );
            }
        }
    }

    /**
     * A name may only delete the asset directory it maps to while no bundle, plugin or other App owns it.
     */
    public function allowsDelete(string $name): bool
    {
        $assetDirectory = $this->getAssetDirectory($name);

        if ($assetDirectory === null) {
            return false;
        }

        return $this->findBundleOwner($assetDirectory) === null
            && $this->findAppOwner($assetDirectory, $name, $this->getInstalledAppNames()) === null;
    }

    /**
     * `assets:install` publishes the Installer without it being a kernel bundle.
     */
    private function findBundleOwner(string $assetDirectory): ?string
    {
        $bundles = [
            ...array_values($this->kernel->getBundles()),
            new Installer(),
            ...array_values($this->pluginLoader->getPluginInstances()->all()),
        ];

        foreach ($bundles as $bundle) {
            if ($this->getAssetDirectory($bundle->getName()) === $assetDirectory) {
                return $bundle->getName();
            }
        }

        return null;
    }

    /**
     * App names are unique regardless of case, so a different spelling of the same name is the app itself.
     *
     * @param list<string> $installedAppNames
     */
    private function findAppOwner(string $assetDirectory, string $exceptName, array $installedAppNames): ?string
    {
        foreach ($installedAppNames as $installedAppName) {
            if (mb_strtolower($installedAppName) === mb_strtolower($exceptName)) {
                continue;
            }

            if ($this->getAssetDirectory($installedAppName) === $assetDirectory) {
                return $installedAppName;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function getInstalledAppNames(): array
    {
        /** @var list<string> */
        return $this->connection->fetchFirstColumn('SELECT `name` FROM `app`');
    }

    /**
     * `assets:install` also publishes app assets without a database, for example during a build.
     * The core then publishes the apps it finds on disk, and the plugin loader may not know every plugin.
     * Every other database error still stops the publishing.
     */
    private function findExtensionOwner(string $assetDirectory, string $appName): ?string
    {
        try {
            $installedAppNames = $this->getInstalledAppNames();
        } catch (DriverException $e) {
            if (!$e instanceof TableNotFoundException && !\in_array($e->getCode(), self::MISSING_DATABASE_ERROR_CODES, true)) {
                throw $e;
            }

            $this->logger->warning(
                \sprintf('The asset directory of the app "%s" was compared with the apps and plugins on disk, because the database is not available.', $appName),
                ['exception' => $e]
            );

            return $this->findPluginOwnerOnDisk($assetDirectory)
                ?? $this->findAppOwner($assetDirectory, $appName, array_column($this->activeAppsLoader->getActiveApps(), 'name'));
        }

        return $this->findAppOwner($assetDirectory, $appName, $installedAppNames);
    }

    private function findPluginOwnerOnDisk(string $assetDirectory): ?string
    {
        $composerFiles = [];

        foreach ([$this->pluginDir, $this->projectDir . '/custom/static-plugins'] as $pluginDirectory) {
            $found = glob($pluginDirectory . '/*/composer.json');

            if (\is_array($found)) {
                array_push($composerFiles, ...$found);
            }
        }

        foreach (InstalledVersions::getInstalledPackagesByType('shopware-platform-plugin') as $package) {
            $installPath = InstalledVersions::getInstallPath($package);

            if ($installPath !== null) {
                $composerFiles[] = $installPath . '/composer.json';
            }
        }

        foreach ($composerFiles as $composerFile) {
            $pluginName = $this->readPluginName($composerFile);

            if ($pluginName !== null && $this->getAssetDirectory($pluginName) === $assetDirectory) {
                return $pluginName;
            }
        }

        return null;
    }

    private function readPluginName(string $composerFile): ?string
    {
        if (!is_file($composerFile)) {
            return null;
        }

        $composerJson = json_decode((string) file_get_contents($composerFile), true);
        $extra = \is_array($composerJson) ? ($composerJson['extra'] ?? null) : null;
        $pluginClass = \is_array($extra) ? ($extra['shopware-plugin-class'] ?? null) : null;

        if (!\is_string($pluginClass) || $pluginClass === '') {
            return null;
        }

        return basename(str_replace('\\', '/', $pluginClass));
    }

    private function getAssetDirectory(string $name): ?string
    {
        if ($this->filesystemRefusesPath($name)) {
            return null;
        }

        $assetDir = (string) preg_replace('/bundle$/D', '', mb_strtolower($name));

        if ($assetDir === '' || str_starts_with($assetDir, '.') || strpbrk($assetDir, '/\\') !== false) {
            return null;
        }

        return $assetDir;
    }

    /**
     * The filesystem treats backslashes as directory separators.
     */
    private function isInsideAssetDirectory(string $relativePath): bool
    {
        if ($this->filesystemRefusesPath($relativePath)) {
            return false;
        }

        return !\in_array('..', explode('/', str_replace('\\', '/', $relativePath)), true);
    }

    /**
     * The filesystem throws on control and format characters and on invalid UTF-8, for which the match fails.
     */
    private function filesystemRefusesPath(string $path): bool
    {
        return preg_match('#\p{C}#u', $path) !== 0;
    }
}
