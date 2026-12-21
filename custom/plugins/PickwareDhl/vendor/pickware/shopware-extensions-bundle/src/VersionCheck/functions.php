<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareExtensionsBundle\VersionCheck;

use Composer\InstalledVersions;
use ReflectionClass;
use Shopware\Core\Kernel;

function minimumShopwareVersion(string $shopwareVersion): bool
{
    return version_compare(getShopwareVersion(), $shopwareVersion, '>=');
}

/**
 * @param array<string, string> $minimumVersionsPerMajor e.g. ['6.6' => '6.6.10.9', '6.7' => '6.7.9.3']
 */
function minimumShopwareVersionPerMajor(array $minimumVersionsPerMajor): bool
{
    $currentVersion = getShopwareVersion();

    foreach ($minimumVersionsPerMajor as $majorVersion => $minimumVersion) {
        if (str_starts_with($currentVersion, $majorVersion . '.')) {
            return version_compare($currentVersion, $minimumVersion, '>=');
        }
    }

    // If current version doesn't match any specified major version, check if it's newer than the
    // highest specified major. Returns true for 6.8 when 6.6/6.7 are specified, false for 6.5.
    $specifiedMajorVersions = array_keys($minimumVersionsPerMajor);

    // Guard against empty array
    if (empty($specifiedMajorVersions)) {
        return false;
    }

    // Use version_compare for correct semantic versioning
    $highestSpecifiedMajor = array_reduce(
        $specifiedMajorVersions,
        fn($carry, $version) => version_compare($version, $carry, '>') ? $version : $carry,
        $specifiedMajorVersions[0],
    );

    return version_compare($currentVersion, $highestSpecifiedMajor, '>');
}

/**
 * Plugin vendor directories can register Composer metadata listing another Shopware, so only the package that contains the loaded kernel counts.
 */
function getShopwareVersion(): string
{
    $kernelPath = realpath((string) (new ReflectionClass(Kernel::class))->getFileName());
    if ($kernelPath === false) {
        return Kernel::SHOPWARE_FALLBACK_VERSION;
    }

    foreach (InstalledVersions::getAllRawData() as $installedPackages) {
        foreach (['shopware/platform', 'shopware/core'] as $packageName) {
            $package = $installedPackages['versions'][$packageName] ?? [];
            $installPath = isset($package['install_path']) ? realpath($package['install_path']) : false;
            if ($installPath === false || !str_starts_with($kernelPath, $installPath . DIRECTORY_SEPARATOR)) {
                continue;
            }

            $version = sanitizeComposerVersion($package['version'] ?? null);
            if ($version !== null) {
                return $version;
            }
        }
    }

    return Kernel::SHOPWARE_FALLBACK_VERSION;
}

/**
 * Returns the version string if it is a valid numeric version usable by version_compare(), or null otherwise.
 * In dev setups, Composer may report non-numeric versions like "dev-trunk" which version_compare() cannot
 * handle correctly.
 */
function sanitizeComposerVersion(?string $version): ?string
{
    if ($version !== null && preg_match('/^\\d/', $version) === 1) {
        return $version;
    }

    return null;
}
