<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\Migration;

use Doctrine\DBAL\Connection;
use Pickware\PhpStandardLibrary\Json\Json;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1792689133RemoveIncotermsUnsupportedByDhlFromShippingMethodConfigs extends MigrationStep
{
    private const INCOTERMS_SUPPORTED_FOR_EUROPAKET = [
        'DAP',
        'DDP',
    ];

    public function getCreationTimestamp(): int
    {
        return 1792689133;
    }

    public function update(Connection $connection): void
    {
        $shippingMethodConfigs = $connection->fetchAllAssociative(
            <<<SQL
                SELECT
                    id,
                    shipment_config AS config
                FROM pickware_shipping_shipping_method_config
                WHERE carrier_technical_name = 'dhl'
                SQL,
        );

        foreach ($shippingMethodConfigs as $shippingMethodConfig) {
            $config = Json::decodeToArray($shippingMethodConfig['config']);
            if (!array_key_exists('incotermInternational', $config) && !array_key_exists('incotermEurope', $config)) {
                continue;
            }

            unset($config['incotermInternational']);
            $incotermEurope = $config['incotermEurope'] ?? null;
            if ($incotermEurope !== null && !in_array($incotermEurope, self::INCOTERMS_SUPPORTED_FOR_EUROPAKET, true)) {
                // DHL itself ships Europaket with a no longer offered Incoterm as DAP.
                $config['incotermEurope'] = 'DAP';
            }

            $connection->executeStatement(
                <<<SQL
                    UPDATE pickware_shipping_shipping_method_config
                    SET shipment_config = :config
                    WHERE id = :id
                    SQL,
                [
                    'config' => Json::stringify($config),
                    'id' => $shippingMethodConfig['id'],
                ],
            );
        }
    }

    public function updateDestructive(Connection $connection): void {}
}
