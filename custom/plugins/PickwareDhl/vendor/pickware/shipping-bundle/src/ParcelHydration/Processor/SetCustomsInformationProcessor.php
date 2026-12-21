<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\ParcelHydration\Processor;

use InvalidArgumentException;
use Pickware\ShippingBundle\CustomsInformation\Model\CountrySpecificTariffNumberCollection;
use Pickware\ShippingBundle\CustomsInformation\Model\Extension\CountrySpecificTariffNumberProductExtension;
use Pickware\ShippingBundle\Notifications\NotificationService;
use Pickware\ShippingBundle\Parcel\ParcelItem;
use Pickware\ShippingBundle\ParcelHydration\CustomsInformationCustomFieldSet;
use Pickware\ShippingBundle\ParcelHydration\CustomsInformationManufacturerCustomFieldSet;
use Pickware\ShippingBundle\ParcelHydration\Event\ResolveMissingMidCodesEvent;
use Pickware\ShippingBundle\ParcelHydration\OrderLineItemParcelMapping;
use Pickware\ShippingBundle\ParcelHydration\ParcelHydrationNotification;
use Pickware\ShippingBundle\Shipment\Country;
use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Framework\Context;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * This processor sets customs-related information on each parcel item based on the product's custom fields.
 */
class SetCustomsInformationProcessor implements ParcelItemsProcessor
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {}

    /**
     * @param OrderLineItemParcelMapping[] $items
     * @return OrderLineItemParcelMapping[]
     */
    public function process(array $items, ProcessorContext $processorContext): array
    {
        /** @var array<string, ParcelItem[]> $parcelItemsByProductIdWithMissingMidCode */
        $parcelItemsByProductIdWithMissingMidCode = [];

        foreach ($items as $item) {
            $orderLineItem = $item->getOrderLineItem();
            $parcelItem = $item->getParcelItem();

            if (!$parcelItem) {
                continue;
            }

            $product = $orderLineItem->getProduct();

            if (!$product) {
                // If the product was deleted, we cannot set any customs information.
                continue;
            }

            $customFields = $product->getTranslation('customFields');
            $productName = $product->getName() ?: $product->getTranslation('name');

            $description = $customFields[CustomsInformationCustomFieldSet::CUSTOM_FIELD_NAME_CUSTOMS_INFORMATION_DESCRIPTION] ?? '';
            if (!$description) {
                // If no explicit description for this product was provided, use the product name as fallback
                $description = $productName;
            }

            $parcelItem->setCustomsDescription($description);
            $parcelItem->setTariffNumber(
                $this->resolveTariffNumber($product, $processorContext->getDestinationCountryIsoCode()),
            );

            try {
                if ($customFields[CustomsInformationCustomFieldSet::CUSTOM_FIELD_NAME_CUSTOMS_INFORMATION_COUNTRY_OF_ORIGIN] ?? null) {
                    $country = new Country(
                        $customFields[CustomsInformationCustomFieldSet::CUSTOM_FIELD_NAME_CUSTOMS_INFORMATION_COUNTRY_OF_ORIGIN],
                    );
                } else {
                    $country = null;
                }
                $parcelItem->setCountryOfOrigin($country);
            } catch (InvalidArgumentException $exception) {
                // Since the customs information are optional, we can ignore this error, add a notification and continue
                // with the remaining parcel items (without throwing an Exception).
                $this->notificationService->emit(
                    ParcelHydrationNotification::parcelItemCustomsInformationInvalid(
                        $orderLineItem->getLabel(),
                        $exception,
                    ),
                );
            }

            $parcelItem->setIntendedUse(
                $customFields[CustomsInformationCustomFieldSet::CUSTOM_FIELD_NAME_CUSTOMS_INFORMATION_INTENDED_USE] ?? null,
            );
            $parcelItem->setMaterialContent(
                $customFields[CustomsInformationCustomFieldSet::CUSTOM_FIELD_NAME_CUSTOMS_INFORMATION_MATERIAL_CONTENT] ?? null,
            );

            $manufacturerCustomFields = $product->getManufacturer()?->getTranslation('customFields');
            $parcelItem->setMidCode(
                $manufacturerCustomFields[CustomsInformationManufacturerCustomFieldSet::CUSTOM_FIELD_NAME_CUSTOMS_INFORMATION_MID_CODE] ?? null,
            );

            if (!$parcelItem->getMidCode()) {
                $parcelItemsByProductIdWithMissingMidCode[$product->getId()][] = $parcelItem;
            }
        }

        $this->resolveMissingMidCodes($parcelItemsByProductIdWithMissingMidCode, $processorContext->getShopwareContext());

        return $items;
    }

    private function resolveTariffNumber(ProductEntity $product, ?string $destinationCountryIsoCode): ?string
    {
        $tariffNumbers = $this->getCountrySpecificTariffNumbers($product);
        if (($tariffNumbers === null || $tariffNumbers->count() === 0) && $product->getParent() !== null) {
            $tariffNumbers = $this->getCountrySpecificTariffNumbers($product->getParent());
        }

        return $tariffNumbers?->getTariffNumberForDestinationCountry($destinationCountryIsoCode);
    }

    private function getCountrySpecificTariffNumbers(ProductEntity $product): ?CountrySpecificTariffNumberCollection
    {
        $tariffNumbers = $product->getExtension(CountrySpecificTariffNumberProductExtension::PROPERTY_NAME);

        return $tariffNumbers instanceof CountrySpecificTariffNumberCollection ? $tariffNumbers : null;
    }

    /**
     * @param array<string, ParcelItem[]> $parcelItemsByProductId
     */
    private function resolveMissingMidCodes(array $parcelItemsByProductId, Context $context): void
    {
        if (count($parcelItemsByProductId) === 0) {
            return;
        }

        $event = new ResolveMissingMidCodesEvent(array_keys($parcelItemsByProductId), $context);
        $this->eventDispatcher->dispatch($event);

        foreach ($parcelItemsByProductId as $productId => $parcelItems) {
            $midCode = $event->getMidCode($productId);
            if ($midCode === null) {
                continue;
            }
            foreach ($parcelItems as $parcelItem) {
                $parcelItem->setMidCode($midCode);
            }
        }
    }
}
