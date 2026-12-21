<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Shipment\Blueprint;

use BackedEnum;
use Pickware\DalBundle\EntityManager;
use Pickware\ShippingBundle\CustomsInformation\Model\CustomerCustomsIdentificationNumberCollection;
use Pickware\ShippingBundle\CustomsInformation\Model\CustomerCustomsIdentificationNumberDefinition;
use Pickware\ShippingBundle\CustomsInformation\Model\OrderAddressCustomsIdentificationNumberCollection;
use Pickware\ShippingBundle\CustomsInformation\Model\OrderAddressCustomsIdentificationNumberDefinition;
use Pickware\ShippingBundle\CustomsInformation\Model\SenderCustomsIdentificationNumberCollection;
use Pickware\ShippingBundle\CustomsInformation\Model\SenderCustomsIdentificationNumberDefinition;
use Pickware\ShippingBundle\CustomsInformation\Model\ShippingMethodConfigAddressRole;
use Pickware\ShippingBundle\CustomsInformation\Model\ShippingMethodConfigCustomsIdentificationNumberCollection;
use Pickware\ShippingBundle\CustomsInformation\Model\ShippingMethodConfigCustomsIdentificationNumberDefinition;
use Pickware\ShippingBundle\Shipment\CustomsIdentificationNumber;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;

class CustomsIdentificationNumberResolver
{
    public function __construct(private readonly EntityManager $entityManager) {}

    /**
     * Numbers linked to the sales channel win over the global ones (linked to no sales channel), mirroring how the
     * sales-channel-specific system config overrides the global one.
     *
     * @return list<CustomsIdentificationNumber>
     */
    public function findForSender(?string $salesChannelId, Context $context): array
    {
        if ($salesChannelId !== null) {
            $salesChannelNumbers = $this->findSenderCustomsIdentificationNumbers($salesChannelId, $context);
            if ($salesChannelNumbers !== []) {
                return $salesChannelNumbers;
            }
        }

        return $this->findSenderCustomsIdentificationNumbers(null, $context);
    }

    /**
     * @return list<CustomsIdentificationNumber>
     */
    public function findForAlternativeSender(string $shippingMethodConfigId, Context $context): array
    {
        return $this->findForShippingMethodConfigAddressRole(
            $shippingMethodConfigId,
            ShippingMethodConfigAddressRole::AlternativeSender,
            $context,
        );
    }

    /**
     * @return list<CustomsIdentificationNumber>
     */
    public function findForImporterOfRecords(string $shippingMethodConfigId, Context $context): array
    {
        return $this->findForShippingMethodConfigAddressRole(
            $shippingMethodConfigId,
            ShippingMethodConfigAddressRole::ImporterOfRecords,
            $context,
        );
    }

    /**
     * @return list<CustomsIdentificationNumber>
     */
    private function findForShippingMethodConfigAddressRole(
        string $shippingMethodConfigId,
        ShippingMethodConfigAddressRole $addressRole,
        Context $context,
    ): array {
        /** @var ShippingMethodConfigCustomsIdentificationNumberCollection $links */
        $links = $this->entityManager->findBy(
            ShippingMethodConfigCustomsIdentificationNumberDefinition::class,
            self::createSortedCriteria([
                'shippingMethodConfigId' => $shippingMethodConfigId,
                'addressRole' => $addressRole,
            ]),
            $context,
            ['customsIdentificationNumber'],
        );

        return $links->asCustomsIdentificationNumbers();
    }

    /**
     * Numbers linked to the Order address win over the ones linked to the customer, because they capture the numbers
     * given for this specific Order, while the customer's numbers apply to all of their Orders.
     *
     * @return list<CustomsIdentificationNumber>
     */
    public function findForReceiver(?string $orderAddressId, ?string $customerId, Context $context): array
    {
        if ($orderAddressId !== null) {
            $orderAddressNumbers = $this->findForOrderAddress($orderAddressId, $context);
            if ($orderAddressNumbers !== []) {
                return $orderAddressNumbers;
            }
        }
        if ($customerId === null) {
            return [];
        }

        return $this->findForCustomer($customerId, $context);
    }

    /**
     * @return list<CustomsIdentificationNumber>
     */
    public function findForCustomer(string $customerId, Context $context): array
    {
        /** @var CustomerCustomsIdentificationNumberCollection $links */
        $links = $this->entityManager->findBy(
            CustomerCustomsIdentificationNumberDefinition::class,
            self::createSortedCriteria(['customerId' => $customerId]),
            $context,
            ['customsIdentificationNumber'],
        );

        return $links->asCustomsIdentificationNumbers();
    }

    /**
     * @return list<CustomsIdentificationNumber>
     */
    private function findForOrderAddress(string $orderAddressId, Context $context): array
    {
        /** @var OrderAddressCustomsIdentificationNumberCollection $links */
        $links = $this->entityManager->findBy(
            OrderAddressCustomsIdentificationNumberDefinition::class,
            self::createSortedCriteria(['orderAddressId' => $orderAddressId]),
            $context,
            ['customsIdentificationNumber'],
        );

        return $links->asCustomsIdentificationNumbers();
    }

    /**
     * @return list<CustomsIdentificationNumber>
     */
    private function findSenderCustomsIdentificationNumbers(?string $salesChannelId, Context $context): array
    {
        /** @var SenderCustomsIdentificationNumberCollection $links */
        $links = $this->entityManager->findBy(
            SenderCustomsIdentificationNumberDefinition::class,
            self::createSortedCriteria(['salesChannelId' => $salesChannelId]),
            $context,
            ['customsIdentificationNumber'],
        );

        return $links->asCustomsIdentificationNumbers();
    }

    /**
     * @param array<string, mixed> $filters
     */
    private static function createSortedCriteria(array $filters): Criteria
    {
        $criteria = new Criteria();
        foreach ($filters as $field => $value) {
            $criteria->addFilter(new EqualsFilter($field, $value instanceof BackedEnum ? $value->value : $value));
        }
        $criteria->addSorting(
            new FieldSorting('customsIdentificationNumber.issuerCountryIsoCode'),
            new FieldSorting('customsIdentificationNumber.type'),
            new FieldSorting('customsIdentificationNumber.number'),
        );

        return $criteria;
    }
}
