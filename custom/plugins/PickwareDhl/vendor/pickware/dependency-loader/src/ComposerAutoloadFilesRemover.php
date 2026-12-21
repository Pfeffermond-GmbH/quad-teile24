<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DependencyLoader;

use RuntimeException;

// phpcs:disable ShopwarePlugins.Functions.NativeJsonMethods

class ComposerAutoloadFilesRemover
{
    /**
     * Shopware autoloads Mysql.php as a PHP < 8.4 shim for Pdo\Mysql. When Composer boots a plugin-local vendor
     * directory, loading that shim again can redeclare the class, so we strip it from the plugin-local autoload
     * metadata.
     *
     * @var array<string, int>
     */
    private const AUTOLOAD_FILE_PATH_SUFFIXES_TO_REMOVE_BEFORE_PHP_VERSION_ID = [
        'Framework/Adapter/Database/Mysql.php' => 80400,
    ];

    public static function removeConfiguredFiles(string $pluginPath): void
    {
        $autoloadFilePathSuffixesToRemove = self::getConfiguredAutoloadFilePathSuffixesToRemove();
        if ($autoloadFilePathSuffixesToRemove === []) {
            return;
        }

        $pluginPath = rtrim($pluginPath, '/');
        foreach (
            [
                sprintf('%s/vendor/composer/autoload_files.php', $pluginPath),
                sprintf('%s/vendor/composer/autoload_static.php', $pluginPath),
            ] as $composerAutoloadFile
        ) {
            if (!is_file($composerAutoloadFile)) {
                continue;
            }

            $contents = self::readFile($composerAutoloadFile);
            $updatedContents = preg_replace(
                sprintf('~^.*(?:%s).*\\R?~m', self::buildAutoloadFileSuffixPattern($autoloadFilePathSuffixesToRemove)),
                '',
                $contents,
            );
            if ($updatedContents === null) {
                throw new RuntimeException(sprintf('Failed to patch %s.', $composerAutoloadFile));
            }

            if ($updatedContents === $contents) {
                continue;
            }

            self::writeFile($composerAutoloadFile, $updatedContents);
        }

        $installedJsonFile = sprintf('%s/vendor/composer/installed.json', $pluginPath);
        if (is_file($installedJsonFile)) {
            $installedJson = json_decode(self::readFile($installedJsonFile), true, 512, JSON_THROW_ON_ERROR);
            $hasInstalledJsonChanges = false;

            if (isset($installedJson['packages'])) {
                $packages = &$installedJson['packages'];
            } else {
                $packages = &$installedJson;
            }

            foreach ($packages as &$package) {
                if (!isset($package['autoload']['files']) || !is_array($package['autoload']['files'])) {
                    continue;
                }

                $originalFiles = $package['autoload']['files'];
                $package['autoload']['files'] = array_values(array_filter(
                    $originalFiles,
                    static fn(string $file): bool => !self::shouldRemoveAutoloadFile(
                        $file,
                        $autoloadFilePathSuffixesToRemove,
                    ),
                ));

                if (count($package['autoload']['files']) === count($originalFiles)) {
                    continue;
                }

                $hasInstalledJsonChanges = true;
            }
            unset($package, $packages);

            if ($hasInstalledJsonChanges) {
                $updatedInstalledJsonContents = json_encode(
                    $installedJson,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
                );
                if ($updatedInstalledJsonContents === false) {
                    throw new RuntimeException(sprintf('Failed to encode %s.', $installedJsonFile));
                }

                self::writeFile($installedJsonFile, $updatedInstalledJsonContents . "\n");
            }
        }
    }

    /**
     * @param list<string> $autoloadFilePathSuffixesToRemove
     */
    private static function buildAutoloadFileSuffixPattern(array $autoloadFilePathSuffixesToRemove): string
    {
        return implode('|', array_map(
            static fn(string $path): string => preg_quote($path, '~'),
            $autoloadFilePathSuffixesToRemove,
        ));
    }

    /**
     * @param list<string> $autoloadFilePathSuffixesToRemove
     */
    private static function shouldRemoveAutoloadFile(string $file, array $autoloadFilePathSuffixesToRemove): bool
    {
        foreach ($autoloadFilePathSuffixesToRemove as $autoloadFilePathSuffix) {
            if (str_ends_with($file, $autoloadFilePathSuffix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private static function getConfiguredAutoloadFilePathSuffixesToRemove(): array
    {
        return array_keys(array_filter(
            self::AUTOLOAD_FILE_PATH_SUFFIXES_TO_REMOVE_BEFORE_PHP_VERSION_ID,
            static fn(int $removeBeforePhpVersionId): bool => PHP_VERSION_ID < $removeBeforePhpVersionId,
        ));
    }

    private static function readFile(string $path): string
    {
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException(sprintf('Failed to read %s.', $path));
        }

        return $contents;
    }

    private static function writeFile(string $path, string $contents): void
    {
        if (file_put_contents($path, $contents) === false) {
            throw new RuntimeException(sprintf('Failed to write %s.', $path));
        }
    }
}
