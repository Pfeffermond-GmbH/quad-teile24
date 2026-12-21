<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\InstallationLibrary\PluginDependencies;

use Composer\Semver\Semver;
use Composer\Semver\VersionParser;
use Doctrine\DBAL\Connection;
use Pickware\PhpStandardLibrary\Json\Json;
use Shopware\Core\Framework\Plugin;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpFoundation\RequestStack;
use Throwable;

/**
 * Shopware boots new plugin code before it checks the plugin's requirements (#18740). A plugin hides its bundles only
 * while the installed version of the required plugin is provably too old, because otherwise the container crashes.
 */
readonly class PluginDependencies
{
    private const PICKWARE_PLUGIN_BASE_CLASS = 'Pickware\\Pickware\\Pickware';

    /**
     * @param array<string, string> $pluginLabels
     */
    private function __construct(
        private string $pluginName,
        private array $pluginLabels,
        private ?UnmetPluginRequirement $unmetRequirement,
    ) {}

    /**
     * @param list<array{baseClass: string, version: string|null}> $pluginInfos the kernel parameter
     *     `kernel.plugin_infos`
     */
    public static function fromPluginInfos(
        Plugin $plugin,
        array $pluginInfos,
        string $requiredPluginComposerName,
        string $requiredPluginBaseClass,
    ): self {
        return self::fromInstalledPlugins($plugin, $pluginInfos, $requiredPluginComposerName, $requiredPluginBaseClass);
    }

    /**
     * The plugin infos of the booted kernel miss a plugin update that ran earlier in the process (`plugin:update:all`).
     */
    public static function fromDatabase(
        Plugin $plugin,
        Connection $db,
        string $requiredPluginComposerName,
        string $requiredPluginBaseClass,
    ): self {
        /** @var list<array{baseClass: string, version: string|null}> $installedPlugins */
        $installedPlugins = $db->fetchAllAssociative('SELECT `base_class` AS `baseClass`, `version` FROM `plugin`');

        return self::fromInstalledPlugins($plugin, $installedPlugins, $requiredPluginComposerName, $requiredPluginBaseClass);
    }

    /**
     * Whatever cannot be evaluated counts as met: hiding the bundles of a plugin that would run disables it for no reason.
     * The Pickware plugin ships the newest erp-bundle, which the dependency loader then loads instead of ERP Starter's.
     *
     * @param list<array{baseClass: string, version: string|null}> $installedPlugins
     */
    private static function fromInstalledPlugins(
        Plugin $plugin,
        array $installedPlugins,
        string $requiredPluginComposerName,
        string $requiredPluginBaseClass,
    ): self {
        try {
            $installedVersionsByBaseClass = array_column($installedPlugins, 'version', 'baseClass');
            /** @var array{require: array<string, string>, extra: array{label: array<string, string>}} $composerJson */
            $composerJson = Json::decodeToArray((string) file_get_contents($plugin->getPath() . '/../composer.json'));
            $constraint = $composerJson['require'][$requiredPluginComposerName];
            $installedVersion = $installedVersionsByBaseClass[$requiredPluginBaseClass] ?? null;
            $isInstalledVersionTooOld = !array_key_exists(self::PICKWARE_PLUGIN_BASE_CLASS, $installedVersionsByBaseClass)
                && $installedVersion !== null
                && VersionParser::parseStability($installedVersion) !== 'dev'
                && !Semver::satisfies($installedVersion, $constraint);

            return new self(
                pluginName: $plugin->getName(),
                pluginLabels: $composerJson['extra']['label'],
                unmetRequirement: $isInstalledVersionTooOld ? new UnmetPluginRequirement($requiredPluginComposerName, $constraint, $installedVersion) : null,
            );
        } catch (Throwable) {
            return new self(pluginName: $plugin->getName(), pluginLabels: [], unmetRequirement: null);
        }
    }

    public function areSatisfied(): bool
    {
        return $this->unmetRequirement === null;
    }

    public function ensureSatisfied(): void
    {
        if ($this->unmetRequirement !== null) {
            throw PluginDependenciesException::requirementNotMet($this->pluginLabels['en-GB'], $this->unmetRequirement);
        }
    }

    public function registerAdministrationNotifier(ContainerBuilder $containerBuilder): void
    {
        $containerBuilder
            ->register(
                PluginDependenciesAdministrationNotifier::class . '.' . $this->pluginName,
                PluginDependenciesAdministrationNotifier::class,
            )
            ->setArguments([
                new Reference(Connection::class),
                new Reference(RequestStack::class),
                Uuid::fromStringToHex('pickware-plugin-dependencies-' . $this->pluginName),
                $this->getAdministrationNotificationMessages(),
            ])
            ->addTag('kernel.event_subscriber');
    }

    /**
     * @return array<string, string>
     */
    private function getAdministrationNotificationMessages(): array
    {
        if ($this->unmetRequirement === null) {
            return [];
        }

        return [
            'de-DE' => sprintf(
                '%s ist inaktiv, bis diese Erweiterung aktualisiert ist: %s %s (installiert: %s). Aktualisiere sie unter Erweiterungen > Meine Erweiterungen.',
                $this->pluginLabels['de-DE'],
                $this->unmetRequirement->getComposerName(),
                $this->unmetRequirement->getConstraint(),
                $this->unmetRequirement->getInstalledVersion(),
            ),
            'en-GB' => sprintf(
                '%s is inactive until this extension is updated: %s %s (installed: %s). Update it under Extensions > My extensions.',
                $this->pluginLabels['en-GB'],
                $this->unmetRequirement->getComposerName(),
                $this->unmetRequirement->getConstraint(),
                $this->unmetRequirement->getInstalledVersion(),
            ),
        ];
    }
}
