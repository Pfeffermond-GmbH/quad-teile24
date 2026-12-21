<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Shipment;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Pickware\ShippingBundle\Shipment\Model\ShippingDirection;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Uuid\Uuid;

class OrderShippingLabelCounter
{
    public function __construct(
        private readonly Connection $connection,
    ) {}

    /**
     * Counts a label per outgoing tracking code (one per parcel), and at least one per shipment that is not cancelled.
     *
     * @param list<string> $orderIds
     * @return array<string, int> keyed by order id, only for orders with at least one shipping label
     */
    public function countShippingLabelsOfOrders(array $orderIds): array
    {
        if (count($orderIds) === 0) {
            return [];
        }

        $rows = $this->connection->fetchAllKeyValue(
            <<<SQL
                SELECT
                    LOWER(HEX(`order_mapping`.`order_id`)),
                    SUM(GREATEST(1, (
                        SELECT COUNT(*)
                        FROM `pickware_shipping_tracking_code` AS `tracking_code`
                        WHERE `tracking_code`.`shipment_id` = `shipment`.`id`
                            AND `tracking_code`.`shipping_direction` = :outgoingShippingDirection
                    )))
                FROM `pickware_shipping_shipment_order_mapping` AS `order_mapping`
                INNER JOIN `pickware_shipping_shipment` AS `shipment`
                    ON `shipment`.`id` = `order_mapping`.`shipment_id`
                WHERE `order_mapping`.`order_id` IN (:orderIds)
                    AND `order_mapping`.`order_version_id` = :liveVersionId
                    AND `shipment`.`cancelled` = 0
                    AND `shipment`.`is_return_shipment` = 0
                GROUP BY `order_mapping`.`order_id`
                SQL,
            [
                'orderIds' => Uuid::fromHexToBytesList($orderIds),
                'liveVersionId' => Uuid::fromHexToBytes(Defaults::LIVE_VERSION),
                'outgoingShippingDirection' => ShippingDirection::Outgoing->value,
            ],
            [
                'orderIds' => ArrayParameterType::BINARY,
                'liveVersionId' => ParameterType::BINARY,
            ],
        );

        return array_map(intval(...), $rows);
    }
}
