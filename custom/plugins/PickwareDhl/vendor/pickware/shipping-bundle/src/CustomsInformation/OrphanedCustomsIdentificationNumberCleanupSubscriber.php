<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\CustomsInformation;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Pickware\ShippingBundle\CustomsInformation\Model\CustomerCustomsIdentificationNumberDefinition;
use Pickware\ShippingBundle\CustomsInformation\Model\OrderAddressCustomsIdentificationNumberDefinition;
use Pickware\ShippingBundle\CustomsInformation\Model\SenderCustomsIdentificationNumberDefinition;
use Pickware\ShippingBundle\CustomsInformation\Model\ShippingMethodConfigCustomsIdentificationNumberDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityDeleteEvent;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Customs identification numbers are immutable tuples shared between senders, shipping method configs, customers and
 * order addresses through link entities. Once the last link to a tuple is removed, nothing can reference it anymore,
 * so it is deleted along with the link.
 */
class OrphanedCustomsIdentificationNumberCleanupSubscriber implements EventSubscriberInterface
{
    private const LINK_ENTITY_NAMES = [
        SenderCustomsIdentificationNumberDefinition::ENTITY_NAME,
        ShippingMethodConfigCustomsIdentificationNumberDefinition::ENTITY_NAME,
        CustomerCustomsIdentificationNumberDefinition::ENTITY_NAME,
        OrderAddressCustomsIdentificationNumberDefinition::ENTITY_NAME,
    ];

    public function __construct(private readonly Connection $connection) {}

    public static function getSubscribedEvents(): array
    {
        return [
            EntityDeleteEvent::class => 'deleteCustomsIdentificationNumbersLeftWithoutLinks',
        ];
    }

    public function deleteCustomsIdentificationNumbersLeftWithoutLinks(EntityDeleteEvent $event): void
    {
        // The links are gone once the event succeeded, so the referenced tuples have to be looked up beforehand.
        $customsIdentificationNumberIds = [];
        foreach (self::LINK_ENTITY_NAMES as $linkEntityName) {
            /** @var list<string> $linkIds */
            $linkIds = $event->getIds($linkEntityName);
            if ($linkIds === []) {
                continue;
            }
            $customsIdentificationNumberIds = array_merge(
                $customsIdentificationNumberIds,
                $this->connection->fetchFirstColumn(
                    sprintf(
                        'SELECT `customs_identification_number_id` FROM `%s` WHERE `id` IN (:linkIds)',
                        $linkEntityName,
                    ),
                    ['linkIds' => Uuid::fromHexToBytesList($linkIds)],
                    ['linkIds' => ArrayParameterType::BINARY],
                ),
            );
        }
        if ($customsIdentificationNumberIds === []) {
            return;
        }

        $event->addSuccess(function() use ($customsIdentificationNumberIds): void {
            $this->connection->executeStatement(
                'DELETE `number`
                FROM `pickware_shipping_customs_identification_number` AS `number`
                WHERE `number`.`id` IN (:ids)
                    AND NOT EXISTS (
                        SELECT 1 FROM `pickware_shipping_sender_customs_identification_number` AS `link`
                        WHERE `link`.`customs_identification_number_id` = `number`.`id`
                    )
                    AND NOT EXISTS (
                        SELECT 1 FROM `pickware_shipping_shipping_method_customs_identification_number` AS `link`
                        WHERE `link`.`customs_identification_number_id` = `number`.`id`
                    )
                    AND NOT EXISTS (
                        SELECT 1 FROM `pickware_shipping_customer_customs_identification_number` AS `link`
                        WHERE `link`.`customs_identification_number_id` = `number`.`id`
                    )
                    AND NOT EXISTS (
                        SELECT 1 FROM `pickware_shipping_order_address_customs_identification_number` AS `link`
                        WHERE `link`.`customs_identification_number_id` = `number`.`id`
                    )',
                ['ids' => array_unique($customsIdentificationNumberIds)],
                ['ids' => ArrayParameterType::BINARY],
            );
        });
    }
}
