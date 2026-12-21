<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Config;

use Mcp\Exception\ToolCallException;
use Pickware\AiBundle\Mcp\Setting\McpSetting;
use Pickware\AiBundle\Mcp\Setting\McpSettingArea;
use Pickware\AiBundle\Mcp\Setting\McpSettingOption;
use Pickware\AiBundle\Mcp\Setting\McpSettingProvider;
use Pickware\AiBundle\Mcp\Setting\McpSettingScope;
use Pickware\AiBundle\Mcp\Setting\McpSettingType;
use Pickware\DalBundle\EntityManager;
use Pickware\DalBundle\Translation;
use Pickware\PhpStandardLibrary\Json\Json;
use Pickware\ShippingBundle\Carrier\Model\CarrierCollection;
use Pickware\ShippingBundle\Carrier\Model\CarrierDefinition;
use Pickware\ShippingBundle\Carrier\Model\CarrierEntity;
use Pickware\ShippingBundle\Config\Model\ShippingMethodConfigDefinition;
use Pickware\ShippingBundle\Config\Model\ShippingMethodConfigEntity;
use Shopware\Core\Framework\Context;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Exposes the shipment, return shipment and storefront configuration that the carriers' YAML descriptions define for
 * the shipping methods using them, for the carriers some shipping method uses, keyed by the carrier's config domain, the configuration and the field name. Fields
 * that only the label creation asks for, such as an insurance amount, and defaults taken from the order are left out.
 */
class ShippingMethodConfigMcpSettingProvider implements McpSettingProvider, ResetInterface
{
    private const CONFIGURATIONS = [
        'shipmentConfig' => [
            'german' => 'Sendung',
            'english' => 'Shipment',
        ],
        'returnShipmentConfig' => [
            'german' => 'Retourensendung',
            'english' => 'Return shipment',
        ],
        'storefrontConfig' => [
            'german' => 'Storefront',
            'english' => 'Storefront',
        ],
    ];
    private const SUPPORTED_FIELD_TYPES = [
        'boolean',
        'number',
        'text',
        'single-select',
        'multi-select',
    ];

    /**
     * @var ?array<string, array{carrierTechnicalName: string, carrierName: string, configuration: key-of<self::CONFIGURATIONS>, fieldName: string}>
     */
    private ?array $fieldsBySettingKey = null;

    /**
     * @var list<McpSetting>
     */
    private array $settings = [];

    public function __construct(
        private readonly EntityManager $entityManager,
    ) {}

    public function reset(): void
    {
        $this->fieldsBySettingKey = null;
        $this->settings = [];
    }

    public function getSettings(): array
    {
        if ($this->fieldsBySettingKey !== null) {
            return $this->settings;
        }
        $this->fieldsBySettingKey = [];
        $context = Context::createDefaultContext();
        // Only shipping methods using a carrier can take its settings, so carriers no shipping method uses are left out
        $carrierTechnicalNames = array_values(array_unique(array_map(
            fn(ShippingMethodConfigEntity $shippingMethodConfig) => $shippingMethodConfig->getCarrierTechnicalName(),
            $this->entityManager->findBy(ShippingMethodConfigDefinition::class, [], $context)->getElements(),
        )));
        if ($carrierTechnicalNames === []) {
            return $this->settings;
        }
        /** @var CarrierCollection $carriers */
        $carriers = $this->entityManager->findBy(CarrierDefinition::class, ['technicalName' => $carrierTechnicalNames], $context);
        foreach ($carriers as $carrier) {
            $carrierPage = new McpSettingArea(new Translation(
                german: sprintf('Versandarten von %s', $carrier->getName()),
                english: sprintf('Shipping methods of %s', $carrier->getName()),
            ));
            foreach (self::CONFIGURATIONS as $configuration => $configurationLabel) {
                $description = match ($configuration) {
                    'shipmentConfig' => $carrier->getShipmentConfigOptions(),
                    'returnShipmentConfig' => $carrier->getReturnShipmentConfigOptions(),
                    'storefrontConfig' => $carrier->getStorefrontConfigOptions(),
                };
                if (self::requiresLabelCreation($description['showConditions'] ?? [])) {
                    continue;
                }
                $this->addSettings(
                    $carrier,
                    $configuration,
                    new McpSettingArea(new Translation(...$configurationLabel), parent: $carrierPage),
                    $description['elements'] ?? [],
                );
            }
        }

        return $this->settings;
    }

    public function getValue(McpSetting $setting, ?string $scopeId, Context $context): mixed
    {
        $field = $this->getField($setting);
        $shippingMethodConfig = $this->getShippingMethodConfig($field, $scopeId, $setting, $context);

        return $this->getConfiguration($shippingMethodConfig, $field['configuration'])[$field['fieldName']] ?? null;
    }

    public function setValue(McpSetting $setting, mixed $value, ?string $scopeId, Context $context): void
    {
        $this->entityManager->runInTransactionWithRetry(function() use ($setting, $value, $scopeId, $context): void {
            $this->entityManager->lockPessimistically(ShippingMethodConfigDefinition::class, ['shippingMethodId' => $scopeId], $context);
            $field = $this->getField($setting);
            $shippingMethodConfig = $this->getShippingMethodConfig($field, $scopeId, $setting, $context);
            $configuration = $this->getConfiguration($shippingMethodConfig, $field['configuration']);
            // A missing value falls back to the carrier's default when a label is created
            $configuration[$field['fieldName']] = $value;
            $this->entityManager->update(
                ShippingMethodConfigDefinition::class,
                [
                    [
                        'id' => $shippingMethodConfig->getId(),
                        $field['configuration'] => array_filter($configuration, fn(mixed $fieldValue) => $fieldValue !== null),
                    ],
                ],
                $context,
            );
        });
    }

    public function getReadAclPrivileges(): array
    {
        return [ShippingMethodConfigDefinition::ENTITY_NAME . ':read'];
    }

    public function getWriteAclPrivileges(): array
    {
        return [ShippingMethodConfigDefinition::ENTITY_NAME . ':update'];
    }

    /**
     * @param key-of<self::CONFIGURATIONS> $configuration
     * @param list<array<string, mixed>> $elements
     */
    private function addSettings(CarrierEntity $carrier, string $configuration, McpSettingArea $area, array $elements): void
    {
        foreach ($elements as $element) {
            if (self::requiresLabelCreation($element['showConditions'] ?? [])) {
                continue;
            }
            if (($element['type'] ?? null) === 'group') {
                $this->addSettings(
                    $carrier,
                    $configuration,
                    isset($element['label']) ? new McpSettingArea(self::translate($element['label']), parent: $area) : $area,
                    $element['elements'] ?? [],
                );

                continue;
            }
            $default = $element['default'] ?? null;
            if (
                !in_array($element['type'] ?? null, self::SUPPORTED_FIELD_TYPES, true)
                || (is_string($default) && str_starts_with($default, '$context.'))
                || (in_array($element['type'], ['single-select', 'multi-select'], true) && ($element['options'] ?? []) === [])
            ) {
                continue;
            }
            $key = sprintf('%s.%s.%s', $carrier->getConfigDomain(), $configuration, $element['name']);
            $this->fieldsBySettingKey[$key] = [
                'carrierTechnicalName' => $carrier->getTechnicalName(),
                'carrierName' => $carrier->getName(),
                'configuration' => $configuration,
                'fieldName' => $element['name'],
            ];
            $showConditions = $element['showConditions'] ?? [];
            $showConditionsDescription = $showConditions === [] ? '' : sprintf(
                'Takes effect only while %s.',
                implode(' and ', array_map(
                    fn(int|string $fieldName, mixed $values) => sprintf(
                        '`%s` is %s',
                        $fieldName,
                        implode(' or ', array_map(fn(mixed $value) => sprintf('`%s`', Json::stringify($value)), (array) $values)),
                    ),
                    array_keys($showConditions),
                    $showConditions,
                )),
            );
            $this->settings[] = new McpSetting(
                key: $key,
                area: $area,
                label: self::translate($element['label']),
                description: trim(sprintf(
                    'Applies to shipping methods using %s. %s %s',
                    $carrier->getName(),
                    isset($element['helpText']) ? McpSetting::describeTranslation(self::translate($element['helpText'])) : '',
                    $showConditionsDescription,
                )),
                type: match ($element['type']) {
                    'boolean' => McpSettingType::Boolean,
                    'number' => McpSettingType::Number,
                    'single-select' => McpSettingType::SingleSelect,
                    'multi-select' => McpSettingType::MultiSelect,
                    default => McpSettingType::Text,
                },
                scope: McpSettingScope::ShippingMethod,
                defaultValue: $default,
                // An option without a value stands for no value, which `null` sets
                options: array_values(array_map(
                    fn(array $option) => new McpSettingOption($option['value'], self::translate($option['label'])),
                    array_filter($element['options'] ?? [], fn(array $option) => $option['value'] !== null),
                )),
                minimum: isset($element['min']) ? (float) $element['min'] : null,
                maximum: isset($element['max']) ? (float) $element['max'] : null,
                nullable: true,
            );
        }
    }

    /**
     * @return array{carrierTechnicalName: string, carrierName: string, configuration: key-of<self::CONFIGURATIONS>, fieldName: string}
     */
    private function getField(McpSetting $setting): array
    {
        $this->getSettings();

        return $this->fieldsBySettingKey[$setting->key];
    }

    /**
     * @param array{carrierTechnicalName: string, carrierName: string, configuration: key-of<self::CONFIGURATIONS>, fieldName: string} $field
     */
    private function getShippingMethodConfig(array $field, ?string $shippingMethodId, McpSetting $setting, Context $context): ShippingMethodConfigEntity
    {
        /** @var ?ShippingMethodConfigEntity $shippingMethodConfig */
        $shippingMethodConfig = $this->entityManager->findOneBy(
            ShippingMethodConfigDefinition::class,
            ['shippingMethodId' => $shippingMethodId],
            $context,
        );
        if ($shippingMethodConfig?->getCarrierTechnicalName() !== $field['carrierTechnicalName']) {
            throw new ToolCallException(sprintf(
                'The setting \'%s\' applies only to shipping methods using %s, and the shipping method \'%s\' does not use it. Read the shipping method\'s carrier from its Pickware shipping method configuration first.',
                $setting->key,
                $field['carrierName'],
                $shippingMethodId,
            ));
        }

        return $shippingMethodConfig;
    }

    /**
     * @param key-of<self::CONFIGURATIONS> $configuration
     * @return array<string, mixed>
     */
    private function getConfiguration(ShippingMethodConfigEntity $shippingMethodConfig, string $configuration): array
    {
        return match ($configuration) {
            'shipmentConfig' => $shippingMethodConfig->getShipmentConfig(),
            'returnShipmentConfig' => $shippingMethodConfig->getReturnShipmentConfig(),
            'storefrontConfig' => $shippingMethodConfig->getStorefrontConfig(),
        };
    }

    /**
     * @param array<string, mixed> $showConditions
     */
    private static function requiresLabelCreation(array $showConditions): bool
    {
        return array_key_exists('$context.isLabelCreation', $showConditions);
    }

    /**
     * @param array{'de-DE'?: string, 'en-GB'?: string} $text
     */
    private static function translate(array $text): Translation
    {
        $english = $text['en-GB'] ?? $text['de-DE'] ?? '';

        return new Translation(german: $text['de-DE'] ?? $english, english: $english);
    }
}
