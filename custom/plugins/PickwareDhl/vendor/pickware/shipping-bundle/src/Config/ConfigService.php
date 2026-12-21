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

use Pickware\ShippingBundle\CarrierConfiguration\CarrierConfigurationStore;
use Pickware\ShippingBundle\CustomsInformation\CarrierCustomsInformationField;
use Pickware\ShippingBundle\ErrorLinks\AdministrationPage;
use Shopware\Core\System\SystemConfig\SystemConfigService;

class ConfigService
{
    private SystemConfigService $systemConfigService;

    // Installers construct this service without the store, before the container knows it.
    public function __construct(
        SystemConfigService $systemConfigService,
        private readonly ?CarrierConfigurationStore $carrierConfigurationStore = null,
    ) {
        $this->systemConfigService = $systemConfigService;
    }

    public function getConfigForSalesChannel(string $configDomain, ?string $salesChannelId): Config
    {
        return $this->getConfig($configDomain, $salesChannelId, inherit: true);
    }

    public function getConfigOfScope(string $configDomain, ?string $salesChannelId): Config
    {
        return $this->getConfig($configDomain, $salesChannelId, inherit: false);
    }

    public function getCommonShippingConfigForSalesChannel(?string $salesChannelId): CommonShippingConfig
    {
        $config = $this->getConfigForSalesChannel(CommonShippingConfig::CONFIG_DOMAIN, $salesChannelId);

        return new CommonShippingConfig($config);
    }

    public function saveConfigForSalesChannel(
        Config $config,
        ?string $salesChannelId,
    ): void {
        $domain = $config->getConfigDomain();
        $carrierTechnicalName = $this->carrierConfigurationStore?->findCentrallyConfiguredCarrierTechnicalNameByConfigDomain($domain);
        if ($carrierTechnicalName !== null) {
            $this->carrierConfigurationStore->setValues($carrierTechnicalName, $salesChannelId, $config->getRawConfig());

            return;
        }
        $this->saveConfigurationArrayForDomainAndSalesChannel($config->getRawConfig(), $domain, $salesChannelId);
        if ($domain === CommonShippingConfig::CONFIG_DOMAIN) {
            $this->saveCustomsInformationOfConfiguredCarriers($config, $salesChannelId);
        }
    }

    // The carriers that describe a customs value read it from their own configuration instead of the common one.
    private function saveCustomsInformationOfConfiguredCarriers(Config $commonShippingConfig, ?string $salesChannelId): void
    {
        foreach ($this->carrierConfigurationStore?->getCentrallyConfiguredCarrierTechnicalNames() ?? [] as $carrierTechnicalName) {
            if (!$this->carrierConfigurationStore->hasConfiguration($carrierTechnicalName)) {
                continue;
            }
            $describedFieldNames = $this->carrierConfigurationStore->findConfigurationDescription($carrierTechnicalName)?->getFieldNames() ?? [];
            $values = [];
            foreach (CarrierCustomsInformationField::cases() as $field) {
                if (in_array($field->value, $describedFieldNames, true) && array_key_exists($field->value, $commonShippingConfig->getRawConfig())) {
                    $values[$field->value] = $commonShippingConfig[$field->value];
                }
            }
            $this->carrierConfigurationStore->setValues($carrierTechnicalName, $salesChannelId, $values);
        }
    }

    private function getConfig(string $configDomain, ?string $salesChannelId, bool $inherit): Config
    {
        // In the system scope, so that every user who may create labels gets the credentials they need.
        $carrierTechnicalName = $this->carrierConfigurationStore?->findCentrallyConfiguredCarrierTechnicalNameByConfigDomain($configDomain);
        if ($carrierTechnicalName !== null) {
            return new Config(
                $configDomain,
                $this->carrierConfigurationStore->getValues($carrierTechnicalName, $salesChannelId, $inherit),
                $this->carrierConfigurationStore->findConfigurationDescription($carrierTechnicalName),
                AdministrationPage::carrierConfiguration(
                    $carrierTechnicalName,
                    $this->carrierConfigurationStore->getCarrierName($carrierTechnicalName),
                ),
            );
        }

        return new Config(
            $configDomain,
            self::stripDomainFromKeys($this->systemConfigService->getDomain($configDomain, $salesChannelId, $inherit), $configDomain),
        );
    }

    /**
     * @param array<string, mixed> $array
     * @return array<string, mixed>
     */
    private static function stripDomainFromKeys(array $array, string $domain): array
    {
        $prefix = $domain . '.';
        $arrayWithStrippedDomain = [];
        foreach ($array as $key => $value) {
            // SystemConfigService::getDomain() also returns keys of other domains that are configured on Symfony
            // level. Writing them back would create keys under our own config domain.
            if (!str_starts_with((string) $key, $prefix)) {
                continue;
            }
            $arrayWithStrippedDomain[mb_substr((string) $key, mb_strlen($prefix))] = $value;
        }

        return $arrayWithStrippedDomain;
    }

    /**
     * @param array<string, mixed> $configArray
     */
    private function saveConfigurationArrayForDomainAndSalesChannel(
        array $configArray,
        string $domain,
        ?string $salesChannelId,
    ): void {
        foreach ($configArray as $key => $value) {
            $key = $domain . '.' . $key;
            $this->systemConfigService->set($key, $value, $salesChannelId);
        }
    }
}
