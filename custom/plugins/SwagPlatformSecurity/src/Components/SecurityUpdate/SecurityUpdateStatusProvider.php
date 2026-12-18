<?php declare(strict_types=1);

namespace Swag\Security\Components\SecurityUpdate;

use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Plugin\KernelPluginLoader\KernelPluginLoader;
use Swag\Security\Components\AbstractSecurityFix;
use Swag\Security\Components\State;
use Swag\Security\SwagPlatformSecurity;

/**
 * @internal
 *
 * @phpstan-import-type PluginInfo from KernelPluginLoader
 */
#[Package('framework')]
readonly class SecurityUpdateStatusProvider
{
    /**
     * @param list<PluginInfo> $pluginInfos
     * @param list<class-string<AbstractSecurityFix>> $knownIssues
     */
    public function __construct(
        private SecurityReleaseFeedLoader $feedLoader,
        private SecurityUpdateStatusCalculator $calculator,
        private array $pluginInfos,
        private State $state,
        private array $knownIssues,
        private string $shopwareVersion,
    ) {
    }

    public function getStatus(): SecurityUpdateStatus
    {
        $installedPluginVersion = $this->getInstalledPluginVersion();

        // The plugin infos always contain the version of a loaded plugin, their type only allows it to be missing
        if ($installedPluginVersion === null) {
            return new SecurityUpdateStatus(SecurityUpdateStatus::LEVEL_NONE);
        }

        $pluginReleases = $this->feedLoader->getPluginReleases();
        $coreSecurityReleases = $this->feedLoader->getCoreSecurityReleases();

        $status = $this->calculator->calculate(
            $installedPluginVersion,
            $this->shopwareVersion,
            $pluginReleases,
            $coreSecurityReleases,
        );

        $level = $status->level;
        $latestCoreSecurityRelease = $status->latestCoreSecurityRelease;
        $vulnerabilities = null;
        if ($level === SecurityUpdateStatus::LEVEL_CRITICAL && $latestCoreSecurityRelease !== null) {
            $fixedVulnerabilities = [];
            $isComplete = true;
            foreach ($this->calculator->getMissingCoreSecurityReleases($this->shopwareVersion, $coreSecurityReleases) as $coreSecurityRelease) {
                $releaseVulnerabilities = $this->feedLoader->getFixedVulnerabilities($coreSecurityRelease);

                // A failed changelog is empty as well, so the advisories of that release are unknown
                $isComplete = $isComplete && $releaseVulnerabilities !== [];
                $fixedVulnerabilities = [...$fixedVulnerabilities, ...$releaseVulnerabilities];
            }

            $vulnerabilities = VulnerabilitySummary::fromFixedVulnerabilities($fixedVulnerabilities, $this->getIgnoredAdvisories());

            if ($isComplete && $vulnerabilities->count === 0) {
                $level = SecurityUpdateStatus::LEVEL_WARNING;
                $latestCoreSecurityRelease = null;
                $vulnerabilities = null;
            }
        }

        return new SecurityUpdateStatus(
            $level,
            $status->latestPluginVersion,
            $latestCoreSecurityRelease,
            $vulnerabilities,
        );
    }

    private function getInstalledPluginVersion(): ?string
    {
        foreach ($this->pluginInfos as $pluginInfo) {
            if ($pluginInfo['name'] === SwagPlatformSecurity::PLUGIN_NAME) {
                return $pluginInfo['version'];
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function getIgnoredAdvisories(): array
    {
        $ignoredAdvisories = [];
        foreach ($this->knownIssues as $knownIssue) {
            // An available but inactive fix was disabled, so the shop is still affected.
            // Active fixes protect the shop, and known issues outside the affected versions do not affect it.
            if (\in_array($knownIssue, $this->state->getAvailableFixes(), true)
                && !\in_array($knownIssue, $this->state->getActiveFixes(), true)) {
                continue;
            }

            $ignoredAdvisories = [...$ignoredAdvisories, ...$knownIssue::getAdvisories()];
        }

        return $ignoredAdvisories;
    }
}
