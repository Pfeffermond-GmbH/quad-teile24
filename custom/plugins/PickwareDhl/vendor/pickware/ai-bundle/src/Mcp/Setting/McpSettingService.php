<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\Setting;

use Mcp\Exception\ToolCallException;
use Pickware\DalBundle\EntityManager;
use Shopware\Core\Checkout\Shipping\ShippingMethodDefinition;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SalesChannel\SalesChannelDefinition;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Contracts\Service\ResetInterface;

class McpSettingService implements ResetInterface
{
    /**
     * @var ?array<string, array{setting: McpSetting, provider: McpSettingProvider}>
     */
    private ?array $settingsByKey = null;

    /**
     * @param iterable<McpSettingProvider> $settingProviders
     */
    public function __construct(
        #[AutowireIterator(McpSettingProvider::DI_CONTAINER_TAG)]
        private readonly iterable $settingProviders,
        private readonly EntityManager $entityManager,
        private readonly DefinitionInstanceRegistry $definitionInstanceRegistry,
    ) {}

    public function reset(): void
    {
        $this->settingsByKey = null;
    }

    /**
     * @return array<string, McpSetting> the settings by key
     */
    public function getSettings(): array
    {
        return array_map(fn(array $entry) => $entry['setting'], $this->getSettingEntries());
    }

    public function getSetting(string $key): McpSetting
    {
        return $this->getEntry($key)['setting'];
    }

    /**
     * @return list<string>
     */
    public function getReadAclPrivileges(): array
    {
        return $this->collectAclPrivileges(fn(McpSettingProvider $provider) => $provider->getReadAclPrivileges());
    }

    /**
     * @return list<string>
     */
    public function getWriteAclPrivileges(): array
    {
        return $this->collectAclPrivileges(fn(McpSettingProvider $provider) => [
            ...$provider->getReadAclPrivileges(),
            ...$provider->getWriteAclPrivileges(),
        ]);
    }

    /**
     * Lists settings like a CLI for system settings: without an area it returns every area with the labels of its
     * settings, with an area the settings of every area that contains it, one line each with key, type and scope. The model matches the merchant's words, in any language,
     * against the areas and labels, so the service does no language processing.
     *
     * @return array<string, string>
     */
    public function findSettings(?string $area): array
    {
        $areaFilter = mb_strtolower(trim($area ?? ''));
        $settings = array_filter(
            $this->getSettings(),
            fn(McpSetting $setting) => $areaFilter !== '' && (
                str_contains(mb_strtolower($setting->area->getPath()->getEnglish()), $areaFilter)
                || str_contains(mb_strtolower($setting->area->getPath()->getGerman()), $areaFilter)
            ),
        );
        if ($settings === []) {
            return [
                'areas' => $this->getLabelIndex(),
                'hint' => $areaFilter === '' ? 'Pass an `area` to list the keys of its settings.' : 'No area matches. Pass an area of the index.',
            ];
        }

        return [
            'settings' => $this->groupByArea($settings),
            'hint' => 'A setting can sit in the area of another feature. Before saying that no setting covers the request, call `find_settings` without an `area` and read the labels of every area.',
        ];
    }

    /**
     * The areas by settings page, with their number of settings.
     */
    public function getAreaIndex(): string
    {
        $countsByPage = [];
        foreach ($this->getSettings() as $setting) {
            $page = $setting->area->getPage();
            $pageLabel = McpSetting::describeTranslation($page->label);
            $area = McpSetting::describeTranslation($setting->area->getPathBelow($page));
            $countsByPage[$pageLabel][$area] = ($countsByPage[$pageLabel][$area] ?? 0) + 1;
        }

        return implode("\n", array_map(
            fn(string $page, array $counts) => sprintf('%s: %s', $page, implode('; ', array_map(
                fn(string $area, int $count) => sprintf('%s (%d)', $area, $count),
                array_keys($counts),
                $counts,
            ))),
            array_keys($countsByPage),
            $countsByPage,
        ));
    }

    public function getValue(string $key, ?string $salesChannelId, ?string $shippingMethodId, Context $context): mixed
    {
        ['setting' => $setting, 'provider' => $provider] = $this->getEntry($key);
        $setting->assertNotSecret();
        $this->assertAllowed($provider->getReadAclPrivileges(), $context);

        return $provider->getValue($setting, $this->resolveScopeId($setting, $salesChannelId, $shippingMethodId, $context), $context);
    }

    /**
     * @return array{key: string, previousValue: mixed, value: mixed}
     */
    public function setValue(string $key, mixed $value, ?string $salesChannelId, ?string $shippingMethodId, Context $context): array
    {
        ['setting' => $setting, 'provider' => $provider] = $this->getEntry($key);
        $setting->assertNotSecret();
        $this->assertAllowed([...$provider->getReadAclPrivileges(), ...$provider->getWriteAclPrivileges()], $context);
        $scopeId = $this->resolveScopeId($setting, $salesChannelId, $shippingMethodId, $context);
        $normalizedValue = $setting->normalizeValue($value);
        $this->assertReferencedEntitiesExist($setting, $normalizedValue, $context);

        $previousValue = $provider->getValue($setting, $scopeId, $context);
        $provider->setValue($setting, $normalizedValue, $scopeId, $context);

        return [
            'key' => $key,
            'previousValue' => $previousValue,
            'value' => $normalizedValue,
        ];
    }

    /**
     * Every area with the labels of its settings, one line each, so that the model finds a setting by its label even
     * when the area is named after another feature.
     */
    private function getLabelIndex(): string
    {
        $labelsByArea = [];
        foreach ($this->getSettings() as $setting) {
            $labelsByArea[McpSetting::describeTranslation($setting->area->getPath())][] = McpSetting::describeTranslation($setting->label);
        }

        return implode("\n", array_map(
            fn(string $area, array $labels) => sprintf('%s: %s', $area, implode('; ', $labels)),
            array_keys($labelsByArea),
            $labelsByArea,
        ));
    }

    /**
     * @return array<string, array{setting: McpSetting, provider: McpSettingProvider}>
     */
    private function getSettingEntries(): array
    {
        if ($this->settingsByKey === null) {
            $this->settingsByKey = [];
            foreach ($this->settingProviders as $provider) {
                foreach ($provider->getSettings() as $setting) {
                    $this->settingsByKey[$setting->key] = [
                        'setting' => $setting,
                        'provider' => $provider,
                    ];
                }
            }
        }

        return $this->settingsByKey;
    }

    /**
     * @return array{setting: McpSetting, provider: McpSettingProvider}
     */
    private function getEntry(string $key): array
    {
        if (isset($this->getSettingEntries()[$key])) {
            return $this->getSettingEntries()[$key];
        }
        // The edit distance between the keys finds a mistyped or half-remembered key without any language processing
        $distances = [];
        foreach (array_keys($this->getSettings()) as $candidate) {
            $distances[$candidate] = levenshtein(mb_strtolower($key), mb_strtolower($candidate));
        }
        asort($distances);
        $closestKeys = array_slice(array_keys($distances), 0, 5);

        throw new ToolCallException(sprintf(
            'The setting \'%s\' does not exist or is not available through tools. Settings that no bundle exposes can only be managed in the administration. Find settings with `find_settings`.%s',
            $key,
            $closestKeys === [] ? '' : sprintf(' The closest keys: %s.', implode(', ', $closestKeys)),
        ));
    }

    /**
     * @param array<McpSetting> $settings
     */
    private function groupByArea(array $settings): string
    {
        $linesByArea = [];
        foreach ($settings as $setting) {
            $linesByArea[McpSetting::describeTranslation($setting->area->getPath())][] = sprintf('- `%s`: %s (%s, %s)', $setting->key, McpSetting::describeTranslation($setting->label), $setting->type->value, $setting->scope->value);
        }

        return implode("\n", array_map(
            fn(string $area, array $lines) => sprintf("%s:\n%s", $area, implode("\n", $lines)),
            array_keys($linesByArea),
            $linesByArea,
        ));
    }

    /**
     * @param callable(McpSettingProvider): list<string> $getPrivileges
     * @return list<string>
     */
    private function collectAclPrivileges(callable $getPrivileges): array
    {
        $privileges = [];
        foreach ($this->settingProviders as $provider) {
            $privileges = [
                ...$privileges,
                ...$getPrivileges($provider),
            ];
        }

        return array_values(array_unique($privileges));
    }

    /**
     * @param list<string> $privileges
     */
    private function assertAllowed(array $privileges, Context $context): void
    {
        $missingPrivileges = array_values(array_filter($privileges, fn(string $privilege) => !$context->isAllowed($privilege)));
        if ($missingPrivileges !== []) {
            throw new ToolCallException(sprintf(
                'The user lacks the permissions \'%s\' this setting requires.',
                implode('\', \'', $missingPrivileges),
            ));
        }
    }

    private function resolveScopeId(McpSetting $setting, ?string $salesChannelId, ?string $shippingMethodId, Context $context): ?string
    {
        if ($shippingMethodId !== null && $setting->scope !== McpSettingScope::ShippingMethod) {
            throw new ToolCallException(sprintf(
                'The setting \'%s\' does not apply per shipping method. Omit the shipping method ID.',
                $setting->key,
            ));
        }

        return match ($setting->scope) {
            McpSettingScope::Global => $salesChannelId === null ? null : throw new ToolCallException(sprintf(
                'The setting \'%s\' applies to all sales channels and cannot be read or changed for one sales channel. Omit the sales channel ID.',
                $setting->key,
            )),
            McpSettingScope::SalesChannel => $salesChannelId === null ? null : $this->assertExists(
                SalesChannelDefinition::class,
                $salesChannelId,
                'sales channel',
                $context,
            ),
            McpSettingScope::ShippingMethod => match (true) {
                $salesChannelId !== null => throw new ToolCallException(sprintf(
                    'The setting \'%s\' applies per shipping method, not per sales channel. Pass the shipping method ID instead.',
                    $setting->key,
                )),
                $shippingMethodId === null => throw new ToolCallException(sprintf(
                    'The setting \'%s\' applies per shipping method. Pass the ID of the shipping method; look it up by name if the merchant names it.',
                    $setting->key,
                )),
                default => $this->assertExists(ShippingMethodDefinition::class, $shippingMethodId, 'shipping method', $context),
            },
        };
    }

    /**
     * @param class-string<EntityDefinition<Entity>> $definitionClass
     */
    private function assertExists(string $definitionClass, string $id, string $entityLabel, Context $context): string
    {
        // The stores fall back to the value for all sales channels for an unknown sales channel instead of failing
        if (!Uuid::isValid(mb_strtolower($id)) || $this->entityManager->findByPrimaryKey($definitionClass, mb_strtolower($id), $context) === null) {
            throw new ToolCallException(sprintf('No %s with the ID \'%s\' exists.', $entityLabel, $id));
        }

        return mb_strtolower($id);
    }

    private function assertReferencedEntitiesExist(McpSetting $setting, mixed $normalizedValue, Context $context): void
    {
        if ($setting->entityName === null || $normalizedValue === null) {
            return;
        }
        $ids = is_array($normalizedValue) ? $normalizedValue : [$normalizedValue];
        $existingIds = $this->entityManager->findIdsBy(
            $this->definitionInstanceRegistry->getByEntityName($setting->entityName)::class,
            ['id' => $ids],
            $context,
        );
        $missingIds = array_diff($ids, array_filter($existingIds, is_string(...)));
        if ($missingIds !== []) {
            throw new ToolCallException(sprintf(
                'The setting \'%s\' references no existing %s with the ID \'%s\'.',
                $setting->key,
                $setting->entityName,
                implode('\', \'', $missingIds),
            ));
        }
    }
}
