<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\DemoData;

use League\Flysystem\FilesystemOperator;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Talks to the Zenit demo data API (ZenitThemeDemoDataApi). The API is public and read-only, so
 * there is no key. Set lists and manifests are cached briefly, the media files are downloaded by
 * DemoSetProvider when a set is imported.
 */
class DemoDataApiClient
{
    private const DEFAULT_BASE_URL = 'https://api.zenit.design/v1';
    private const CACHE_TTL = 600; // 10 minutes cached - so not every click in the admin asks the API again
    private const PREVIEW_STORAGE_DIR = 'zen-demodata-preview';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly CacheInterface $cache,
        private readonly FilesystemOperator $publicFilesystem,
    ) {}

    // the API's host, files are only downloaded from it
    public function host(): string
    {
        return (string) parse_url($this->baseUrl(), PHP_URL_HOST);
    }

    /**
     * @param string $version the theme version, the API only offers the sets it may import
     * @return array<string, array<string, mixed>> the sets by name, in the order they are shown
     */
    public function sets(string $version = ''): array
    {
        $cacheKey = 'zen_demodata.sets-' . (preg_replace('/[^A-Za-z0-9_.-]/', '_', $version) ?: 'any');

        $response = $this->cache->get($cacheKey, function (ItemInterface $item, bool &$save) use ($version) {
            $item->expiresAfter(self::CACHE_TTL);

            $data = $this->getJson('/demodata', $version !== '' ? ['version' => $version] : []);

            $save = $data !== null;

            return $data;
        });

        if ($response === null) {
            throw new DemoDataApiException('The demo data API could not be reached.');
        }

        $sets = $response['sets'] ?? [];

        foreach ($sets as $name => $set) {
            $sets[$name]['previewUrl'] = $this->mirrorPreview((string) ($set['previewUrl'] ?? ''), (string) $name);
            $sets[$name]['thumbUrl'] = $this->mirrorPreview((string) ($set['thumbUrl'] ?? ''), $name . '-thumb');
        }

        return $sets;
    }

    /**
     * @return array<string, mixed> the manifest of one set, see DemoSetData::fromManifest()
     */
    public function manifest(string $name): array
    {
        if (preg_match('/^[a-z0-9-]+$/', $name) !== 1) {
            throw new DemoDataApiException(sprintf('Unknown demo set "%s".', $name));
        }

        $manifest = $this->cache->get('zen_demodata.manifest-' . $name, function (ItemInterface $item, bool &$save) use ($name) {
            $item->expiresAfter(self::CACHE_TTL);

            $data = $this->getJson('/demodata/' . $name);
            $save = $data !== null;

            return $data;
        });

        if ($manifest === null) {
            throw new DemoDataApiException(sprintf('The demo set "%s" could not be loaded.', $name));
        }

        return $manifest;
    }

    /**
     * @return array<string, mixed> what belongs to no set (footer, service, manufacturer), see GlobalDemoData::fromManifest()
     */
    public function globalData(): array
    {
        $global = $this->cache->get('zen_demodata.global', function (ItemInterface $item, bool &$save) {
            $item->expiresAfter(self::CACHE_TTL);

            $data = $this->getJson('/demodata/_global');
            $save = $data !== null;

            return $data;
        });

        if ($global === null) {
            throw new DemoDataApiException('The global demo data could not be loaded.');
        }

        return $global;
    }

    /**
     * Tells the API that a set was imported for statistics
     */
    public function reportImport(string $name): void
    {
        $tracking = $_SERVER['ZENIT_API_USAGE_TRACKING'] ?? $_ENV['ZENIT_API_USAGE_TRACKING'] ?? true;

        if (in_array($tracking, [false, 0, '0', 'false'], true) || preg_match('/^[a-z0-9-]+$/', $name) !== 1) {
            return;
        }

        try {
            $this->httpClient->request('POST', $this->baseUrl() . '/demodata/' . $name . '/imports', ['timeout' => 3])->getStatusCode();
        } catch (\Throwable) {
        }
    }

    /**
     * Streams a file into $target. The caller checks size and checksum.
     */
    public function download(string $url, string $target, ?int $maxBytes = null): void
    {
        if ((string) parse_url($url, PHP_URL_HOST) !== $this->host()) {
            throw new DemoDataApiException('Refusing to download from a host other than the demo data API.');
        }

        $handle = fopen($target, 'wb');

        if ($handle === false) {
            throw new DemoDataApiException(sprintf('Cannot write "%s".', $target));
        }

        try {
            // no redirects: the host was checked for this url only
            $response = $this->httpClient->request('GET', $url, ['timeout' => 20, 'max_redirects' => 0]);

            if ($response->getStatusCode() !== 200) {
                throw new DemoDataApiException(sprintf('Download of "%s" failed (%d).', $url, $response->getStatusCode()));
            }

            $written = 0;

            foreach ($this->httpClient->stream($response) as $chunk) {
                $content = $chunk->getContent();
                $written += strlen($content);

                if ($maxBytes !== null && $written > $maxBytes) {
                    throw new DemoDataApiException(sprintf('"%s" is larger than the manifest says.', $url));
                }

                fwrite($handle, $content);
            }
        } catch (\Throwable $exception) {
            fclose($handle);
            @unlink($target);

            throw $exception instanceof DemoDataApiException ? $exception : new DemoDataApiException($exception->getMessage(), 0, $exception);
        }

        fclose($handle);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getJson(string $path, array $query = []): ?array
    {
        try {
            $response = $this->httpClient->request('GET', $this->baseUrl() . $path, [
                'query' => $query,
                'headers' => ['Accept' => 'application/json'],
                'timeout' => 10,
            ]);

            if ($response->getStatusCode() !== 200) {
                return null;
            }

            $data = json_decode($response->getContent(), true);

            return is_array($data) ? $data : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function baseUrl(): string
    {
        // the override is for testing against a local API
        return rtrim((string) ($_SERVER['ZENIT_DEMODATA_API_URL'] ?? $_ENV['ZENIT_DEMODATA_API_URL'] ?? self::DEFAULT_BASE_URL), '/');
    }

    // Copies a preview into the shop's public folder so the admin never loads from the API itself (privacy, firewalls, CSP)
    private function mirrorPreview(string $sourceUrl, string $name): ?string
    {
        $parts = parse_url($sourceUrl);
        parse_str($parts['query'] ?? '', $query);
        $hash = preg_replace('/[^a-z0-9]/', '', strtolower((string) ($query['v'] ?? '')));

        if (($parts['host'] ?? '') !== $this->host() || preg_match('/^[a-z0-9-]+$/', $name) !== 1 || $hash === '') {
            return null;
        }

        $path = self::PREVIEW_STORAGE_DIR . '/' . $name . '-' . $hash . '.webp';

        try {
            if (!$this->publicFilesystem->fileExists($path)) {
                $image = $this->httpClient->request('GET', $sourceUrl, ['timeout' => 10, 'max_redirects' => 0])->getContent();

                if ((@getimagesizefromstring($image)['mime'] ?? '') !== 'image/webp') {
                    return null;
                }

                $this->publicFilesystem->write($path, $image);
            }

            return $this->publicFilesystem->publicUrl($path);
        } catch (\Throwable) {
            return null;
        }
    }
}