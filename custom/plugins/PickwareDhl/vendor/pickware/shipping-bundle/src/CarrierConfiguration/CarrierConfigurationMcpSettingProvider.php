<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\CarrierConfiguration;

use Mcp\Exception\ToolCallException;
use Pickware\AiBundle\Mcp\Setting\McpSetting;
use Pickware\AiBundle\Mcp\Setting\McpSettingArea;
use Pickware\AiBundle\Mcp\Setting\McpSettingOption;
use Pickware\AiBundle\Mcp\Setting\McpSettingProvider;
use Pickware\AiBundle\Mcp\Setting\McpSettingScope;
use Pickware\AiBundle\Mcp\Setting\McpSettingType;
use Pickware\DalBundle\EntityManager;
use Pickware\DalBundle\Translation;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Pickware\ShippingBundle\Carrier\Model\CarrierCollection;
use Pickware\ShippingBundle\Carrier\Model\CarrierDefinition;
use Pickware\ShippingBundle\CarrierConfiguration\Description\ConfigurationFieldOption;
use Pickware\ShippingBundle\CarrierConfiguration\Description\ConfigurationFieldType;
use Pickware\ShippingBundle\CarrierConfiguration\Description\TranslatedText;
use Pickware\ShippingBundle\Config\ConfigException;
use Pickware\ShippingBundle\FeaturePermission\PickwareShippingFeaturePermissionsProvider;
use Shopware\Core\Framework\Context;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Exposes the fields of every configured carrier, keyed by the carrier's config domain and the field name.
 * Credentials and bank details are listed as secrets without their values; values only an action sets stay unlisted.
 */
class CarrierConfigurationMcpSettingProvider implements McpSettingProvider, ResetInterface
{
    // Groups of credentials and bank details whose text fields are secrets, including the ones carriers store as plain
    // text, such as API keys and client IDs
    private const SECRET_GROUP_NAMES = [
        'credentials',
        'connectCredentials',
        'endpoint',
        'bankAccountData',
        'bankTransfer',
    ];

    // DHL's return receivers are filled by fetching them from the contract
    private const EXCLUDED_GROUP_NAMES = ['returnReceivers'];

    /**
     * @var ?array<string, array{carrierTechnicalName: string, fieldName: string}>
     */
    private ?array $fieldsBySettingKey = null;

    /**
     * @var list<McpSetting>
     */
    private array $settings = [];

    public function __construct(
        private readonly CarrierConfigurationStore $carrierConfigurationStore,
        private readonly EntityManager $entityManager,
        private readonly FeatureFlagService $featureFlagService,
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
        // Credentials cannot be entered through the setting tools, so carriers without a configuration are left out
        $carrierTechnicalNames = array_values(array_filter(
            $this->carrierConfigurationStore->getCentrallyConfiguredCarrierTechnicalNames(),
            $this->carrierConfigurationStore->hasConfiguration(...),
        ));
        if ($carrierTechnicalNames === []) {
            return $this->settings;
        }
        /** @var CarrierCollection $carriers */
        $carriers = $this->entityManager->findBy(
            CarrierDefinition::class,
            ['technicalName' => $carrierTechnicalNames],
            Context::createDefaultContext(),
        );
        foreach ($carriers as $carrier) {
            $description = $this->carrierConfigurationStore->findConfigurationDescription($carrier->getTechnicalName());
            $carrierPage = new McpSettingArea(new Translation(
                german: sprintf('Versanddienstleister %s', $carrier->getName()),
                english: sprintf('Shipping carrier %s', $carrier->getName()),
            ));
            foreach ($description?->getGroups() ?? [] as $group) {
                if (
                    in_array($group->getName(), self::EXCLUDED_GROUP_NAMES, true)
                    || ($group->getFeatureFlag() !== null && !$this->featureFlagService->isActive($group->getFeatureFlag()))
                ) {
                    continue;
                }
                foreach ($group->getFields() as $field) {
                    if ($field->isReadOnly()) {
                        continue;
                    }
                    $isSecret = $field->getType() === ConfigurationFieldType::Password
                        || ($field->getType() === ConfigurationFieldType::Text && in_array($group->getName(), self::SECRET_GROUP_NAMES, true));
                    $key = $carrier->getConfigDomain() . '.' . $field->getName();
                    $this->fieldsBySettingKey[$key] = [
                        'carrierTechnicalName' => $carrier->getTechnicalName(),
                        'fieldName' => $field->getName(),
                    ];
                    $options = array_map(
                        fn(ConfigurationFieldOption $option) => new McpSettingOption($option->getValue(), self::translate($option->getLabel())),
                        $field->getOptions(),
                    );
                    $this->settings[] = new McpSetting(
                        key: $key,
                        area: new McpSettingArea(self::translate($group->getLabel()), parent: $carrierPage),
                        label: self::translate($field->getLabel()),
                        description: trim(sprintf(
                            '%s%s A sales channel inherits the value for all sales channels unless it sets its own; `null` for a sales channel restores the inheritance.',
                            $field->getHelpText()?->getEnglish() ?? '',
                            $field->isRequired() ? ' Required: the value for all sales channels cannot be empty.' : '',
                        )),
                        type: $isSecret ? McpSettingType::Secret : match ($field->getType()) {
                            ConfigurationFieldType::Boolean => McpSettingType::Boolean,
                            ConfigurationFieldType::Time => McpSettingType::Time,
                            ConfigurationFieldType::SingleSelect => $options === [] ? McpSettingType::Text : McpSettingType::SingleSelect,
                            ConfigurationFieldType::MultiSelect => $options === [] ? McpSettingType::Json : McpSettingType::MultiSelect,
                            default => McpSettingType::Text,
                        },
                        scope: McpSettingScope::SalesChannel,
                        defaultValue: $isSecret ? null : $field->getDefaultValue(),
                        options: $isSecret ? [] : $options,
                        nullable: true,
                    );
                }
            }
        }

        return $this->settings;
    }

    public function getValue(McpSetting $setting, ?string $scopeId, Context $context): mixed
    {
        ['carrierTechnicalName' => $carrierTechnicalName, 'fieldName' => $fieldName] = $this->getField($setting);

        return $this->carrierConfigurationStore->getValues($carrierTechnicalName, $scopeId, inherit: true)[$fieldName] ?? null;
    }

    public function setValue(McpSetting $setting, mixed $value, ?string $scopeId, Context $context): void
    {
        ['carrierTechnicalName' => $carrierTechnicalName, 'fieldName' => $fieldName] = $this->getField($setting);
        $draft = [$fieldName => $value];
        try {
            $this->carrierConfigurationStore->findScope($carrierTechnicalName, $scopeId)?->validateDraft($draft);
        } catch (ConfigException $exception) {
            // The page's message relies on highlighting the field, which a chat cannot do
            if ($exception->serializeToJsonApiError()->getCode() === NotBlank::IS_BLANK_ERROR) {
                throw new ToolCallException(sprintf('The setting \'%s\' is required and cannot be empty.', $setting->key), previous: $exception);
            }

            throw new ToolCallException($exception->getMessage(), previous: $exception);
        }
        $this->carrierConfigurationStore->setValues($carrierTechnicalName, $scopeId, $draft);
    }

    public function getReadAclPrivileges(): array
    {
        return [PickwareShippingFeaturePermissionsProvider::CONFIGURE_CARRIERS_PRIVILEGE];
    }

    public function getWriteAclPrivileges(): array
    {
        return [PickwareShippingFeaturePermissionsProvider::CONFIGURE_CARRIERS_PRIVILEGE];
    }

    /**
     * @return array{carrierTechnicalName: string, fieldName: string}
     */
    private function getField(McpSetting $setting): array
    {
        $this->getSettings();

        return $this->fieldsBySettingKey[$setting->key];
    }

    private static function translate(TranslatedText $text): Translation
    {
        return new Translation(german: $text->getGerman(), english: $text->getEnglish());
    }
}
