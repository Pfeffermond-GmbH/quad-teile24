<?php declare(strict_types=1);

namespace Swag\Security\Components\SecurityUpdate;

use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Log\Package;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * @internal
 *
 * @phpstan-import-type FixedVulnerability from VulnerabilitySummary
 */
#[Package('framework')]
readonly class SecurityReleaseFeedLoader
{
    public const PLUGIN_RELEASES_URL = 'https://releases.shopware.com/security_plugin_releases.json';
    public const CORE_SECURITY_RELEASES_URL = 'https://releases.shopware.com/security_releases.json';
    public const CORE_CHANGELOG_URL = 'https://releases.shopware.com/changelog/%s.json';

    private const CACHE_KEY_PREFIX = 'swag_security_update_';
    private const CACHE_LIFETIME = 3600;
    // Failures are retried soon, but shops without internet access do not wait for the timeout on every request
    private const FAILURE_CACHE_LIFETIME = 300;
    private const REQUEST_OPTIONS = ['timeout' => 5, 'max_duration' => 10];

    private const PLUGIN_VERSION_PATTERN = '/^\d+\.\d+\.\d+$/';
    private const CORE_VERSION_PATTERN = '/^\d+\.\d+\.\d+\.\d+(-[a-zA-Z0-9]+)?$/';

    public function __construct(
        private HttpClientInterface $client,
        private CacheInterface $cache,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @return list<string>
     */
    public function getPluginReleases(): array
    {
        return $this->getVersions('plugin_releases', self::PLUGIN_RELEASES_URL, self::PLUGIN_VERSION_PATTERN);
    }

    /**
     * @return list<string>
     */
    public function getCoreSecurityReleases(): array
    {
        return $this->getVersions('core_security_releases', self::CORE_SECURITY_RELEASES_URL, self::CORE_VERSION_PATTERN);
    }

    /**
     * @return list<FixedVulnerability>
     */
    public function getFixedVulnerabilities(string $coreVersion): array
    {
        // The version becomes part of the URL, so only well-formed versions may be requested
        if (!preg_match(self::CORE_VERSION_PATTERN, $coreVersion)) {
            return [];
        }

        $url = \sprintf(self::CORE_CHANGELOG_URL, $coreVersion);

        return $this->cache->get(self::CACHE_KEY_PREFIX . 'changelog_' . $coreVersion, function (ItemInterface $item) use ($url): array {
            $changelog = $this->fetch($url);
            if ($changelog === null) {
                $item->expiresAfter(self::FAILURE_CACHE_LIFETIME);

                return [];
            }

            if (!\is_array($changelog['fixedVulnerabilities'] ?? null)) {
                $this->logger->warning('Security changelog {url} does not contain a list of fixed vulnerabilities', ['url' => $url]);
                $item->expiresAfter(self::FAILURE_CACHE_LIFETIME);

                return [];
            }

            $item->expiresAfter(self::CACHE_LIFETIME);

            $vulnerabilities = [];
            foreach ($changelog['fixedVulnerabilities'] as $vulnerability) {
                if (!\is_array($vulnerability)) {
                    continue;
                }

                $severity = $vulnerability['severity'] ?? null;
                $summary = $vulnerability['summary'] ?? null;
                $link = $vulnerability['link'] ?? null;

                // The link is rendered in the Administration, so only external https links are accepted
                if (!\is_string($severity) || !\is_string($summary) || !\is_string($link) || !str_starts_with($link, 'https://')) {
                    continue;
                }

                $vulnerabilities[] = ['severity' => $severity, 'summary' => $summary, 'link' => $link];
            }

            return $vulnerabilities;
        });
    }

    /**
     * @return list<string>
     */
    private function getVersions(string $cacheKey, string $url, string $pattern): array
    {
        return $this->cache->get(self::CACHE_KEY_PREFIX . $cacheKey, function (ItemInterface $item) use ($url, $pattern): array {
            $versions = $this->fetch($url);
            if ($versions === null) {
                $item->expiresAfter(self::FAILURE_CACHE_LIFETIME);

                return [];
            }

            if (!array_is_list($versions)) {
                $this->logger->warning('Security release feed {url} does not contain a list of versions', ['url' => $url]);
                $item->expiresAfter(self::FAILURE_CACHE_LIFETIME);

                return [];
            }

            $item->expiresAfter(self::CACHE_LIFETIME);

            return array_values(array_filter(
                $versions,
                static fn (mixed $version): bool => \is_string($version) && preg_match($pattern, $version) === 1,
            ));
        });
    }

    /**
     * Returns null if the feed could not be loaded, the failure is logged already
     *
     * @return array<mixed>|null
     */
    private function fetch(string $url): ?array
    {
        try {
            return $this->client->request('GET', $url, self::REQUEST_OPTIONS)->toArray();
        } catch (ExceptionInterface $e) {
            $this->logger->warning('Could not load security release feed {url}: {message}', [
                'url' => $url,
                'message' => $e->getMessage(),
                'exception' => $e,
            ]);

            return null;
        }
    }
}
