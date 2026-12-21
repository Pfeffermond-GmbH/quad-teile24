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

use Pickware\DalBundle\EntityManager;
use Pickware\ShippingBundle\CustomsInformation\Model\CountrySpecificTariffNumberCollection;
use Pickware\ShippingBundle\CustomsInformation\Model\CountrySpecificTariffNumberDefinition;
use Pickware\ShippingBundle\CustomsInformation\Model\Extension\CountrySpecificTariffNumberProductExtension;
use Pickware\ShippingBundle\ParcelHydration\CustomsInformationCustomFieldSet;
use Shopware\Core\Content\ImportExport\Event\ImportExportBeforeImportRecordEvent;
use Shopware\Core\Content\Product\ProductDefinition;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Writes the tariff numbers of a product import into the country-specific tariff number entity. Import profiles that
 * still map the legacy tariff number custom field keep working: its value is imported as the default tariff number.
 */
class CountrySpecificTariffNumberImportSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly EntityManager $entityManager,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            ImportExportBeforeImportRecordEvent::class => 'onBeforeImportRecord',
        ];
    }

    public function onBeforeImportRecord(ImportExportBeforeImportRecordEvent $event): void
    {
        if ($event->getConfig()->get('sourceEntity') !== ProductDefinition::ENTITY_NAME) {
            return;
        }

        $record = $event->getRecord();
        $productId = $record['id'] ?? null;
        if (!is_string($productId) || !Uuid::isValid($productId)) {
            return;
        }

        $tariffNumbersByCountryIsoCode = $this->getImportedTariffNumbersByCountryIsoCode($record);
        if ($tariffNumbersByCountryIsoCode === []) {
            return;
        }

        $record[CountrySpecificTariffNumberProductExtension::PROPERTY_NAME] = $this->createTariffNumberPayloads(
            $productId,
            $tariffNumbersByCountryIsoCode,
            $event->getContext(),
        );
        $event->setRecord($record);
    }

    /**
     * @param array<string, mixed> $record
     * @return array<string, string>
     */
    private function getImportedTariffNumbersByCountryIsoCode(array $record): array
    {
        $tariffNumbersByCountryIsoCode = [];
        $importedTariffNumbers = $record[CountrySpecificTariffNumberProductExtension::PROPERTY_NAME] ?? [];
        if (is_array($importedTariffNumbers)) {
            foreach ($importedTariffNumbers as $importedTariffNumber) {
                if (!is_array($importedTariffNumber) || !isset($importedTariffNumber['tariffNumber'])) {
                    continue;
                }
                $countryIsoCode = mb_strtoupper((string) ($importedTariffNumber['countryIsoCode'] ?? ''));
                $tariffNumbersByCountryIsoCode[$countryIsoCode] = (string) $importedTariffNumber['tariffNumber'];
            }
        }

        $legacyTariffNumber = $this->getLegacyDefaultTariffNumber($record);
        if ($legacyTariffNumber !== null && !array_key_exists('', $tariffNumbersByCountryIsoCode)) {
            $tariffNumbersByCountryIsoCode[''] = $legacyTariffNumber;
        }

        return $tariffNumbersByCountryIsoCode;
    }

    /**
     * @param array<string, mixed> $record
     */
    private function getLegacyDefaultTariffNumber(array $record): ?string
    {
        $translations = $record['translations'] ?? null;
        if (!is_array($translations)) {
            return null;
        }

        $legacyTariffNumber = null;
        foreach ($translations as $languageId => $translation) {
            $tariffNumber = $translation['customFields'][CustomsInformationCustomFieldSet::CUSTOM_FIELD_NAME_CUSTOMS_INFORMATION_TARIFF_NUMBER] ?? null;
            if (!is_string($tariffNumber) || trim($tariffNumber) === '') {
                continue;
            }
            if ($languageId === Defaults::LANGUAGE_SYSTEM) {
                return trim($tariffNumber);
            }
            $legacyTariffNumber ??= trim($tariffNumber);
        }

        return $legacyTariffNumber;
    }

    /**
     * @param array<string, string> $tariffNumbersByCountryIsoCode
     * @return list<array<string, string>>
     */
    private function createTariffNumberPayloads(
        string $productId,
        array $tariffNumbersByCountryIsoCode,
        Context $context,
    ): array {
        $existingIdsByCountryIsoCode = $this->getExistingIdsByCountryIsoCode($productId, $context);

        $payloads = [];
        foreach ($tariffNumbersByCountryIsoCode as $countryIsoCode => $tariffNumber) {
            $countryIsoCode = (string) $countryIsoCode;
            $payloads[] = [
                // Derived ids keep a batched import idempotent, whose records are written after all of them were read.
                'id' => $existingIdsByCountryIsoCode[$countryIsoCode] ?? Uuid::fromStringToHex(sprintf(
                    'pickware_shipping_country_specific_tariff_number_%s_%s',
                    $productId,
                    $countryIsoCode,
                )),
                'countryIsoCode' => $countryIsoCode,
                'tariffNumber' => $tariffNumber,
            ];
        }

        return $payloads;
    }

    /**
     * @return array<string, string>
     */
    private function getExistingIdsByCountryIsoCode(string $productId, Context $context): array
    {
        /** @var CountrySpecificTariffNumberCollection $existingTariffNumbers */
        $existingTariffNumbers = $this->entityManager->findBy(
            CountrySpecificTariffNumberDefinition::class,
            ['productId' => $productId],
            $context,
        );

        $existingIdsByCountryIsoCode = [];
        foreach ($existingTariffNumbers as $existingTariffNumber) {
            $existingIdsByCountryIsoCode[mb_strtoupper($existingTariffNumber->getCountryIsoCode())] = $existingTariffNumber->getId();
        }

        return $existingIdsByCountryIsoCode;
    }
}
