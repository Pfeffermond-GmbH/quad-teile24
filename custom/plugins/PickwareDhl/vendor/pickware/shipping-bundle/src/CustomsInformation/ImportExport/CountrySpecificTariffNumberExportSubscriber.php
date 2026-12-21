<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\CustomsInformation\ImportExport;

use Pickware\ShippingBundle\CustomsInformation\Model\CountrySpecificTariffNumberCollection;
use Pickware\ShippingBundle\CustomsInformation\Model\Extension\CountrySpecificTariffNumberProductExtension;
use Pickware\ShippingBundle\ParcelHydration\CustomsInformationCustomFieldSet;
use Shopware\Core\Content\ImportExport\Event\EnrichExportCriteriaEvent;
use Shopware\Core\Content\ImportExport\Event\ImportExportBeforeExportRecordEvent;
use Shopware\Core\Content\ImportExport\Struct\Config;
use Shopware\Core\Content\Product\ProductDefinition;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Exports the default tariff number into the legacy tariff number custom field column so that export profiles created
 * before the country-specific tariff numbers still export the value that is shown in the Administration.
 */
class CountrySpecificTariffNumberExportSubscriber implements EventSubscriberInterface
{
    private const LEGACY_TARIFF_NUMBER_KEY_SUFFIX = 'customFields.' . CustomsInformationCustomFieldSet::CUSTOM_FIELD_NAME_CUSTOMS_INFORMATION_TARIFF_NUMBER;

    public static function getSubscribedEvents(): array
    {
        return [
            EnrichExportCriteriaEvent::class => 'onEnrichExportCriteria',
            ImportExportBeforeExportRecordEvent::class => 'onBeforeExportRecord',
        ];
    }

    public function onEnrichExportCriteria(EnrichExportCriteriaEvent $event): void
    {
        $logEntity = $event->getLogEntity();
        if ($logEntity->getProfile()?->getSourceEntity() !== ProductDefinition::ENTITY_NAME) {
            return;
        }

        if ($this->getLegacyTariffNumberColumns(Config::fromLog($logEntity)) === []) {
            return;
        }

        $event->getCriteria()->addAssociation(CountrySpecificTariffNumberProductExtension::PROPERTY_NAME);
    }

    public function onBeforeExportRecord(ImportExportBeforeExportRecordEvent $event): void
    {
        $config = $event->getConfig();
        if ($config->get('sourceEntity') !== ProductDefinition::ENTITY_NAME) {
            return;
        }

        $legacyTariffNumberColumns = $this->getLegacyTariffNumberColumns($config);
        if ($legacyTariffNumberColumns === []) {
            return;
        }

        $tariffNumbers = $event->getOriginalRecord()['extensions'][CountrySpecificTariffNumberProductExtension::PROPERTY_NAME] ?? null;
        if (!$tariffNumbers instanceof CountrySpecificTariffNumberCollection) {
            return;
        }

        $record = $event->getRecord();
        foreach ($legacyTariffNumberColumns as $legacyTariffNumberColumn) {
            if (array_key_exists($legacyTariffNumberColumn, $record)) {
                $record[$legacyTariffNumberColumn] = $tariffNumbers->getDefaultTariffNumber() ?? '';
            }
        }
        $event->setRecord($record);
    }

    /**
     * @return list<string>
     */
    private function getLegacyTariffNumberColumns(Config $config): array
    {
        $columns = [];
        foreach ($config->getMapping() as $mapping) {
            if (str_ends_with($mapping->getKey(), self::LEGACY_TARIFF_NUMBER_KEY_SUFFIX)) {
                $columns[] = $mapping->getMappedKey();
            }
        }

        return $columns;
    }
}
