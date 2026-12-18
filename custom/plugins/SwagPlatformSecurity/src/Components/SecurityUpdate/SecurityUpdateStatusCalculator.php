<?php declare(strict_types=1);

namespace Swag\Security\Components\SecurityUpdate;

use Shopware\Core\Framework\Log\Package;

/**
 * @internal
 */
#[Package('framework')]
class SecurityUpdateStatusCalculator
{
    /**
     * @param list<string> $pluginReleases
     * @param list<string> $coreSecurityReleases
     */
    public function calculate(
        string $installedPluginVersion,
        string $shopwareVersion,
        array $pluginReleases,
        array $coreSecurityReleases,
    ): SecurityUpdateStatus {
        // Each plugin major supports exactly one Shopware minor (1.x => 6.4, ..., 4.x => 6.7)
        $latestPluginVersion = $this->findLatestInLine($pluginReleases, $this->getLine($installedPluginVersion, 1));

        if ($latestPluginVersion === null || !version_compare($latestPluginVersion, $installedPluginVersion, '>')) {
            return new SecurityUpdateStatus(SecurityUpdateStatus::LEVEL_NONE);
        }

        $missingCoreSecurityReleases = $this->getMissingCoreSecurityReleases($shopwareVersion, $coreSecurityReleases);

        if ($missingCoreSecurityReleases === []) {
            return new SecurityUpdateStatus(SecurityUpdateStatus::LEVEL_WARNING, $latestPluginVersion);
        }

        return new SecurityUpdateStatus(SecurityUpdateStatus::LEVEL_CRITICAL, $latestPluginVersion, $missingCoreSecurityReleases[0]);
    }

    /**
     * Returns the core security releases of the installed line that are newer than the installed version, newest first
     *
     * @param list<string> $coreSecurityReleases
     *
     * @return list<string>
     */
    public function getMissingCoreSecurityReleases(string $shopwareVersion, array $coreSecurityReleases): array
    {
        $line = $this->getLine($shopwareVersion, 2);

        $missing = array_unique(array_filter(
            $coreSecurityReleases,
            static fn (string $version): bool => str_starts_with($version, $line . '.') && version_compare($version, $shopwareVersion, '>'),
        ));

        usort($missing, static fn (string $a, string $b): int => version_compare($b, $a));

        return $missing;
    }

    /**
     * @param list<string> $versions
     */
    private function findLatestInLine(array $versions, string $line): ?string
    {
        $latest = null;

        foreach ($versions as $version) {
            if (!str_starts_with($version, $line . '.')) {
                continue;
            }

            if ($latest === null || version_compare($version, $latest, '>')) {
                $latest = $version;
            }
        }

        return $latest;
    }

    private function getLine(string $version, int $segments): string
    {
        return implode('.', \array_slice(explode('.', $version), 0, $segments));
    }
}
