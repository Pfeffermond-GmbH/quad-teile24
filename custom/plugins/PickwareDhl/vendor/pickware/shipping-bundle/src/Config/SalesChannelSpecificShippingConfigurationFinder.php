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

use Doctrine\DBAL\Connection;
use Pickware\DalBundle\EntityManager;
use Pickware\ShippingBundle\Carrier\Model\CarrierCollection;
use Pickware\ShippingBundle\Carrier\Model\CarrierDefinition;
use Pickware\ShippingBundle\Carrier\Model\CarrierEntity;
use Pickware\ShippingBundle\CarrierConfiguration\CarrierConfigurationStatus;
use Pickware\ShippingBundle\CarrierConfiguration\CarrierConfigurationStore;
use Shopware\Core\Framework\Context;

class SalesChannelSpecificShippingConfigurationFinder
{
    public function __construct(
        private readonly Connection $connection,
        private readonly EntityManager $entityManager,
        private readonly CarrierConfigurationStore $carrierConfigurationStore,
    ) {}

    /**
     * @return list<string>
     */
    public function findSalesChannelIdsWithSpecificShippingConfiguration(Context $context): array
    {
        /** @var CarrierCollection $carriers */
        $carriers = $this->entityManager->findAll(CarrierDefinition::class, $context);
        $configDomains = [
            CommonShippingConfig::CONFIG_DOMAIN,
            ...array_values($carriers->map(fn(CarrierEntity $carrier) => $carrier->getConfigDomain())),
        ];
        $configKeyConditions = implode(' OR ', array_map(
            fn(int $index) => sprintf('`configuration_key` LIKE :configDomain%d', $index),
            array_keys($configDomains),
        ));
        $configKeyParameters = [];
        foreach ($configDomains as $index => $configDomain) {
            $configKeyParameters['configDomain' . $index] = addcslashes($configDomain, '%_') . '.%';
        }

        $salesChannelIds = $this->connection->fetchFirstColumn(
            sprintf(
                'SELECT DISTINCT LOWER(HEX(`sales_channel_id`))
                FROM `system_config`
                WHERE `sales_channel_id` IS NOT NULL AND (%s)',
                $configKeyConditions,
            ),
            $configKeyParameters,
        );
        $salesChannelIdsWithCarrierValues = array_merge(...array_map(
            fn(array $valuesByScope) => array_keys($valuesByScope),
            array_values($this->carrierConfigurationStore->getAllValues()),
        ));

        return array_values(array_unique([
            ...$salesChannelIds,
            ...array_filter($salesChannelIdsWithCarrierValues, fn(string $scope) => $scope !== CarrierConfigurationStatus::DEFAULT_SCOPE),
        ]));
    }
}
