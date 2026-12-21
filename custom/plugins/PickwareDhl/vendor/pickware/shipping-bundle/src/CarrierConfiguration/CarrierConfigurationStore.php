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

use Doctrine\DBAL\Connection;
use Pickware\DalBundle\EntityManager;
use Pickware\PhpStandardLibrary\Json\Json;
use Pickware\ShippingBundle\CarrierConfiguration\Description\CarrierConfigurationDescription;
use Pickware\ShippingBundle\CarrierConfiguration\Model\CarrierConfigurationCollection;
use Pickware\ShippingBundle\CarrierConfiguration\Model\CarrierConfigurationDefinition;
use Pickware\ShippingBundle\CarrierConfiguration\Model\CarrierConfigurationEntity;
use Pickware\ShippingBundle\Config\ConfigException;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\MultiFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Symfony\Contracts\Service\ResetInterface;

class CarrierConfigurationStore implements ResetInterface
{
    /** @var array<string, array{name: string, configDomain: string, isMigrated: bool, configurationDescription: CarrierConfigurationDescription|null}>|null */
    private ?array $carriersByTechnicalName = null;

    public function __construct(
        private readonly Connection $connection,
        private readonly EntityManager $entityManager,
    ) {}

    public function findCentrallyConfiguredCarrierTechnicalNameByConfigDomain(string $configDomain): ?string
    {
        foreach ($this->getCentrallyConfiguredCarrierTechnicalNames() as $carrierTechnicalName) {
            if ($this->getConfigDomain($carrierTechnicalName) === $configDomain) {
                return $carrierTechnicalName;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public function getCarrierTechnicalNames(): array
    {
        return array_map(strval(...), array_keys($this->getCarriersByTechnicalName()));
    }

    /**
     * @return list<string> carriers whose installed release describes its configuration and that were migrated
     */
    public function getCentrallyConfiguredCarrierTechnicalNames(): array
    {
        return array_map(strval(...), array_keys(array_filter(
            $this->getCarriersByTechnicalName(),
            fn(array $carrier) => $carrier['isMigrated'] && $carrier['configurationDescription'] !== null,
        )));
    }

    public function getConfigDomain(string $carrierTechnicalName): string
    {
        return ($this->getCarriersByTechnicalName()[$carrierTechnicalName] ?? throw ConfigException::unknownCarrier($carrierTechnicalName))['configDomain'];
    }

    public function getCarrierName(string $carrierTechnicalName): string
    {
        return ($this->getCarriersByTechnicalName()[$carrierTechnicalName] ?? throw ConfigException::unknownCarrier($carrierTechnicalName))['name'];
    }

    /**
     * @return CarrierConfigurationDescription|null null unless the carrier is centrally configured
     */
    public function findConfigurationDescription(string $carrierTechnicalName): ?CarrierConfigurationDescription
    {
        if (!in_array($carrierTechnicalName, $this->getCentrallyConfiguredCarrierTechnicalNames(), true)) {
            return null;
        }

        return $this->getCarriersByTechnicalName()[$carrierTechnicalName]['configurationDescription'];
    }

    /**
     * @return array<string, mixed> configuration values keyed by field name, without the config domain
     */
    public function getValues(string $carrierTechnicalName, ?string $salesChannelId, bool $inherit): array
    {
        $criteria = (new Criteria())
            ->addFilter(
                new EqualsFilter('carrier.technicalName', $carrierTechnicalName),
                new MultiFilter(MultiFilter::CONNECTION_OR, array_map(
                    fn(?string $scope) => new EqualsFilter('salesChannelId', $scope),
                    $inherit ? array_unique([null, $salesChannelId]) : [$salesChannelId],
                )),
            )
            ->addSorting(new FieldSorting('configurationKey'));
        /** @var CarrierConfigurationCollection $configurations */
        $configurations = $this->entityManager->findBy(CarrierConfigurationDefinition::class, $criteria, Context::createDefaultContext());

        // The values of the sales channel override those of the default scope.
        $values = [];
        foreach (array_unique([null, $salesChannelId]) as $scope) {
            foreach ($configurations->filter(fn(CarrierConfigurationEntity $configuration) => $configuration->getSalesChannelId() === $scope) as $configuration) {
                $value = $configuration->getConfigurationValue()['_value'] ?? null;
                if ($value !== null) {
                    $values[$configuration->getConfigurationKey()] = $value;
                }
            }
        }

        return $values;
    }

    /**
     * A carrier's first save also stores the defaults it leaves unset in the default scope, as reads never fall back to them.
     *
     * @param array<string, mixed> $values field name => value, a null value removes the field from the scope
     */
    public function setValues(string $carrierTechnicalName, ?string $salesChannelId, array $values): void
    {
        if ($values === []) {
            return;
        }

        $context = Context::createDefaultContext();
        $this->entityManager->runInTransactionWithRetry(function() use ($carrierTechnicalName, $salesChannelId, $values, $context): void {
            // Saves of different scopes lock neighbouring gaps of the unique key and deadlock, so they take turns. The
            // carrier is keyed by its technical name, which EntityManager::lockPessimistically() cannot lock.
            $this->connection->fetchOne(
                'SELECT `technical_name` FROM `pickware_shipping_carrier` WHERE `technical_name` = :carrierTechnicalName FOR UPDATE',
                ['carrierTechnicalName' => $carrierTechnicalName],
            );
            $isFirstConfiguration = !$this->hasConfiguration($carrierTechnicalName);

            // The unique key cannot prevent duplicates in the default scope because MySQL never treats NULLs as equal,
            // so replace the rows instead of upserting them.
            $this->entityManager->deleteByCriteria(
                CarrierConfigurationDefinition::class,
                [
                    'carrier.technicalName' => $carrierTechnicalName,
                    'salesChannelId' => $salesChannelId,
                    'configurationKey' => array_map(strval(...), array_keys($values)),
                ],
                $context,
            );

            $payloads = $this->createPayloads($carrierTechnicalName, $salesChannelId, $values);
            if ($isFirstConfiguration) {
                $missingDefaultValues = array_diff_key(
                    $this->findConfigurationDescription($carrierTechnicalName)?->getDefaultValues() ?? [],
                    $salesChannelId === null ? $values : [],
                );
                $payloads = [
                    ...$payloads,
                    ...$this->createPayloads($carrierTechnicalName, null, $missingDefaultValues),
                ];
            }
            $this->entityManager->create(CarrierConfigurationDefinition::class, $payloads, $context);
        });
    }

    /**
     * @param array<string, mixed> $values
     * @return list<array<string, mixed>>
     */
    private function createPayloads(string $carrierTechnicalName, ?string $salesChannelId, array $values): array
    {
        $payloads = [];
        foreach ($values as $field => $value) {
            if ($value !== null) {
                $payloads[] = [
                    'carrierTechnicalName' => $carrierTechnicalName,
                    'salesChannelId' => $salesChannelId,
                    'configurationKey' => (string) $field,
                    'configurationValue' => ['_value' => $value],
                ];
            }
        }

        return $payloads;
    }

    public function hasConfiguration(string $carrierTechnicalName): bool
    {
        return $this->entityManager->findFirstBy(
            CarrierConfigurationDefinition::class,
            new FieldSorting('id'),
            Context::createDefaultContext(),
            ['carrier.technicalName' => $carrierTechnicalName],
        ) !== null;
    }

    /**
     * @return array<string, array<string, array<string, mixed>>> the values keyed by carrier technical name, then by sales
     *     channel id or CarrierConfigurationStatus::DEFAULT_SCOPE, then by field name
     */
    public function getAllValues(): array
    {
        /** @var CarrierConfigurationCollection $configurations */
        $configurations = $this->entityManager->findBy(
            CarrierConfigurationDefinition::class,
            (new Criteria())->addSorting(new FieldSorting('configurationKey')),
            Context::createDefaultContext(),
        );

        $values = [];
        foreach ($configurations as $configuration) {
            $value = $configuration->getConfigurationValue()['_value'] ?? null;
            if ($value === null) {
                continue;
            }
            $scope = $configuration->getSalesChannelId() ?? CarrierConfigurationStatus::DEFAULT_SCOPE;
            $values[$configuration->getCarrierTechnicalName()][$scope][$configuration->getConfigurationKey()] = $value;
        }

        return $values;
    }

    /**
     * @return CarrierConfigurationScope|null null unless the carrier is centrally configured
     */
    public function findScope(string $carrierTechnicalName, ?string $salesChannelId): ?CarrierConfigurationScope
    {
        $configurationDescription = $this->findConfigurationDescription($carrierTechnicalName);
        if ($configurationDescription === null) {
            return null;
        }
        $defaultScopeValues = $configurationDescription->normalizeValues($this->getValues($carrierTechnicalName, null, false));

        return new CarrierConfigurationScope(
            $carrierTechnicalName,
            $configurationDescription,
            $salesChannelId === null ? $defaultScopeValues : $configurationDescription->normalizeValues($this->getValues($carrierTechnicalName, $salesChannelId, false)),
            $salesChannelId === null ? null : $defaultScopeValues,
        );
    }

    public function deleteConfiguration(string $carrierTechnicalName): void
    {
        $this->entityManager->deleteByCriteria(
            CarrierConfigurationDefinition::class,
            ['carrier.technicalName' => $carrierTechnicalName],
            Context::createDefaultContext(),
        );
    }

    public function reset(): void
    {
        $this->carriersByTechnicalName = null;
    }

    /**
     * @return array<string, array{name: string, configDomain: string, isMigrated: bool, configurationDescription: CarrierConfigurationDescription|null}>
     */
    private function getCarriersByTechnicalName(): array
    {
        if ($this->carriersByTechnicalName !== null) {
            return $this->carriersByTechnicalName;
        }

        $rows = $this->connection->fetchAllAssociative(
            <<<SQL
                SELECT
                    `technical_name` AS `technicalName`,
                    `name`,
                    `config_domain` AS `configDomain`,
                    `central_configuration_migrated_at` IS NOT NULL AS `isMigrated`,
                    `configuration_description` AS `configurationDescription`
                FROM `pickware_shipping_carrier`
                SQL,
        );
        $this->carriersByTechnicalName = [];
        foreach ($rows as $row) {
            $this->carriersByTechnicalName[$row['technicalName']] = [
                'name' => $row['name'],
                'configDomain' => $row['configDomain'],
                'isMigrated' => (bool) $row['isMigrated'],
                'configurationDescription' => $row['configurationDescription'] === null ? null : CarrierConfigurationDescription::fromArray(
                    Json::decodeToArray($row['configurationDescription']),
                ),
            ];
        }

        return $this->carriersByTechnicalName;
    }
}
