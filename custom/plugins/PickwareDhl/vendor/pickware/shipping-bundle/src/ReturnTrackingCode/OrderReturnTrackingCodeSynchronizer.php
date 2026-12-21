<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\ReturnTrackingCode;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Pickware\DalBundle\EntityManager;
use Pickware\ShippingBundle\ReturnTrackingCode\Model\OrderReturnTrackingCodeDefinition;
use Pickware\ShippingBundle\Shipment\Model\ShippingDirection;
use Pickware\ShippingBundle\Shipment\ReturnTrackingCodesCustomFieldSet;
use Shopware\Core\Checkout\Order\OrderCollection;
use Shopware\Core\Checkout\Order\OrderDefinition;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;

class OrderReturnTrackingCodeSynchronizer
{
    private const MAX_TRACKING_CODE_LENGTH = 255;

    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly Connection $connection,
    ) {}

    /**
     * Replaces the return tracking codes of the given orders with the codes of their custom field and the incoming
     * tracking codes of their shipments. The latter cover return labels created before the custom field existed.
     *
     * @param list<string> $orderIds
     */
    public function synchronizeReturnTrackingCodesOfOrders(array $orderIds, Context $context): void
    {
        if ($orderIds === []) {
            return;
        }

        $this->entityManager->runInTransactionWithRetry(function() use ($orderIds, $context): void {
            // Without the lock, two synchronizations of the same order could both delete its old codes and then both
            // create its new ones.
            $this->entityManager->lockPessimistically(OrderDefinition::class, ['id' => $orderIds], $context);
            /** @var OrderCollection $orders */
            $orders = $this->entityManager->findBy(OrderDefinition::class, ['id' => $orderIds], $context);
            $incomingTrackingCodesByOrderId = $this->getIncomingTrackingCodesOfShipmentsByOrderId($orderIds);

            $this->entityManager->deleteByCriteria(
                OrderReturnTrackingCodeDefinition::class,
                ['orderId' => $orderIds],
                $context,
            );
            $this->entityManager->create(
                OrderReturnTrackingCodeDefinition::class,
                array_merge(...array_map(
                    fn(OrderEntity $order) => array_map(
                        fn(string $trackingCode) => [
                            'orderId' => $order->getId(),
                            'trackingCode' => $trackingCode,
                        ],
                        $this->getReturnTrackingCodesOfOrder(
                            $order,
                            $incomingTrackingCodesByOrderId[$order->getId()] ?? [],
                        ),
                    ),
                    array_values($orders->getElements()),
                )),
                $context,
            );
        });
    }

    /**
     * Not via the orders' shipment association: before Shopware 6.7.7.0 it loads all shipments when no order has one.
     *
     * @param list<string> $orderIds
     * @return array<string, list<string>>
     */
    private function getIncomingTrackingCodesOfShipmentsByOrderId(array $orderIds): array
    {
        $rows = $this->connection->fetchAllAssociative(
            <<<'SQL'
                SELECT
                    LOWER(HEX(`shipment_order_mapping`.`order_id`)) AS `orderId`,
                    `tracking_code`.`tracking_code` AS `trackingCode`
                FROM `pickware_shipping_shipment_order_mapping` AS `shipment_order_mapping`
                INNER JOIN `pickware_shipping_shipment` AS `shipment`
                    ON `shipment`.`id` = `shipment_order_mapping`.`shipment_id`
                INNER JOIN `pickware_shipping_tracking_code` AS `tracking_code`
                    ON `tracking_code`.`shipment_id` = `shipment`.`id`
                WHERE
                    `shipment_order_mapping`.`order_id` IN (:orderIds)
                    AND `shipment_order_mapping`.`order_version_id` = :liveVersionId
                    AND `shipment`.`cancelled` = 0
                    AND `tracking_code`.`shipping_direction` = :incoming
                SQL,
            [
                'orderIds' => array_map(Uuid::fromHexToBytes(...), $orderIds),
                'liveVersionId' => Uuid::fromHexToBytes(Defaults::LIVE_VERSION),
                'incoming' => ShippingDirection::Incoming->value,
            ],
            ['orderIds' => ArrayParameterType::BINARY],
        );

        $trackingCodesByOrderId = [];
        foreach ($rows as $row) {
            $trackingCodesByOrderId[$row['orderId']][] = $row['trackingCode'];
        }

        return $trackingCodesByOrderId;
    }

    /**
     * @param list<string> $incomingTrackingCodesOfShipments
     * @return list<string>
     */
    private function getReturnTrackingCodesOfOrder(OrderEntity $order, array $incomingTrackingCodesOfShipments): array
    {
        $customFieldValue = $order->getCustomFields()[ReturnTrackingCodesCustomFieldSet::CUSTOM_FIELD_NAME_RETURN_TRACKING_CODES] ?? null;
        $trackingCodes = is_string($customFieldValue) ? explode(',', $customFieldValue) : [];
        array_push($trackingCodes, ...$incomingTrackingCodesOfShipments);

        return array_values(array_unique(array_filter(
            array_map(trim(...), $trackingCodes),
            // A value that does not fit the column is no tracking code, and must not fail the write of the order.
            fn(string $trackingCode) => $trackingCode !== '' && mb_strlen($trackingCode) <= self::MAX_TRACKING_CODE_LENGTH,
        )));
    }
}
