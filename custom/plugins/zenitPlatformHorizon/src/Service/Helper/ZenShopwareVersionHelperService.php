<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\Helper;

use Composer\InstalledVersions;

class ZenShopwareVersionHelperService
{
    public function getVersion(): string
    {
        return InstalledVersions::getVersion('shopware/core') ?? 'unknown';
    }

    public function compareVersion(string $version, string $operator): bool
    {
        return version_compare($this->getVersion(), $version, $operator);
    }
}