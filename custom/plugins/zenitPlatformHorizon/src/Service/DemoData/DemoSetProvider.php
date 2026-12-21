<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\DemoData;

/**
 * Hands out the demo sets from the API. get() and getAll() only need the manifests (ids can be
 * derived from those), prepare() additionally downloads the files one import step needs.
 */
class DemoSetProvider
{
    private const WORK_DIR = 'zen-demodata';
    private const STALE_AFTER = 86400;
    private const GLOBAL_WORK_DIR = '_global';

    public function __construct(
        private readonly DemoDataApiClient $client,
    ) {}

    /**
     * @param string $version the theme version, only sets it may import are listed
     * @return array<string, array<string, mixed>> set name => label, order, default, version, counts and a local preview url
     */
    public function list(string $version = ''): array
    {
        return $this->client->sets($version);
    }

    /**
     * @return list<DemoSetData> the sets the version may import, in the order the API lists them
     */
    public function getAll(string $version = ''): array
    {
        return array_map(fn(string $name) => $this->get($name), array_keys($this->list($version)));
    }

    public function get(string $name): DemoSetData
    {
        $set = DemoSetData::fromManifest($this->client->manifest($name));

        if ($set->technicalName !== $name) {
            throw new DemoDataApiException(sprintf('Unknown demo set "%s".', $name));
        }

        return $set;
    }

    public function globalData(): GlobalDemoData
    {
        return GlobalDemoData::fromManifest($this->client->globalData());
    }

    public function reportImport(string $name): void
    {
        $this->client->reportImport($name);
    }

    /**
     * The set with its files on disk for one import step ('categories', 'products' with a slice,
     * or a page role). Files that were downloaded before and still match their checksum are reused.
     */
    public function prepare(DemoSetData $set, string $step, int $offset = 0, int $limit = 0): DemoSetData
    {
        $root = $this->workDir($set->technicalName);

        foreach ($set->filesForStep($step, $offset, $limit) as $path) {
            $this->ensureFile($set->files, $set->mediaBaseUrl, false, $root, $path);
        }

        foreach ($set->pages as $page) {
            if (DemoSetData::pageRole($page['technicalName']) === $step) {
                $this->writePageExport($root, $page);
            }
        }

        return $set->withBasePath($root);
    }

    /**
     * The global data with its files on disk for one import step ('footer', 'service' or 'manufacturer').
     */
    public function prepareGlobal(GlobalDemoData $global, string $step): GlobalDemoData
    {
        $root = $this->workDir(self::GLOBAL_WORK_DIR);

        foreach ($global->filesForStep($step) as $path) {
            $this->ensureFile($global->files, $global->mediaBaseUrl, true, $root, $path);
        }

        if ($step === DemoSetData::AREA_FOOTER || $step === DemoSetData::AREA_SERVICE) {
            foreach ($global->pagesFor($step) as $page) {
                $this->writePageExport($root, $page);
            }
        }

        return $global->withBasePath($root);
    }

    // Uploaded media is copied by the media service, so nothing has to stay once an import is done.
    // Sets that were left behind by an aborted import are cleaned up on the next one.
    public function pruneStale(): void
    {
        $base = sys_get_temp_dir() . '/' . self::WORK_DIR;

        if (!is_dir($base)) {
            return;
        }

        foreach (glob($base . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
            if (filemtime($dir) < time() - self::STALE_AFTER) {
                $this->removeDir($dir);
            }
        }
    }

    private function workDir(string $setName): string
    {
        $dir = sys_get_temp_dir() . '/' . self::WORK_DIR . '/' . $setName;

        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new DemoDataApiException(sprintf('Cannot create "%s".', $dir));
        }

        touch($dir);

        return $dir;
    }

    /**
     * @param array<string, array{size: int, sha256: string}> $files
     * @param bool $global the files are those of the global data, their paths start with "global/" there
     */
    private function ensureFile(array $files, string $mediaBaseUrl, bool $global, string $root, string $path): void
    {
        $this->assertSafePath($path);

        $info = $files[$path];
        $target = $root . '/' . $path;

        if (is_file($target) && filesize($target) === $info['size'] && hash_file('sha256', $target) === $info['sha256']) {
            return;
        }

        if (!is_dir(dirname($target)) && !mkdir(dirname($target), 0755, true) && !is_dir(dirname($target))) {
            throw new DemoDataApiException(sprintf('Cannot create "%s".', dirname($target)));
        }

        $part = $target . '.part';

        // the global files sit in a folder of their own, without the prefix
        $remotePath = $global && str_starts_with($path, DemoSetData::GLOBAL_PREFIX) ? substr($path, strlen(DemoSetData::GLOBAL_PREFIX)) : $path;

        $this->client->download(
            rtrim($mediaBaseUrl, '/') . '/' . implode('/', array_map('rawurlencode', explode('/', $remotePath))),
            $part,
            (int) $info['size']
        );

        if (filesize($part) !== $info['size'] || hash_file('sha256', $part) !== $info['sha256']) {
            @unlink($part);

            throw new DemoDataApiException(sprintf('"%s" of the demo data is corrupt.', $path));
        }

        rename($part, $target);
    }

    // paths come from the API's response, they must never leave the work folder
    private function assertSafePath(string $path): void
    {
        if ($path === '' || str_starts_with($path, '/') || in_array('..', explode('/', $path), true)) {
            throw new DemoDataApiException(sprintf('Unsafe file path "%s".', $path));
        }
    }

    /**
     * The layout and its media manifest go to disk in the format the CMS import reads.
     *
     * @param array<string, mixed> $page
     */
    private function writePageExport(string $root, array $page): void
    {
        $this->assertSafePath($page['dir']);

        $dir = $root . '/' . $page['dir'];

        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new DemoDataApiException(sprintf('Cannot create "%s".', $dir));
        }

        // a file that is not written must stop the import here, not leave a layout out unnoticed
        $files = [
            'cms-page.json' => [$page['cmsPage']],
            'media-manifest.json' => $page['mediaManifest'] ?? new \stdClass(),
        ];

        foreach ($files as $name => $content) {
            $json = json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

            if (file_put_contents($dir . '/' . $name, $json) === false) {
                throw new DemoDataApiException(sprintf('Cannot write "%s".', $dir . '/' . $name));
            }
        }
    }

    private function removeDir(string $dir): void
    {
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST) as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }

        @rmdir($dir);
    }
}