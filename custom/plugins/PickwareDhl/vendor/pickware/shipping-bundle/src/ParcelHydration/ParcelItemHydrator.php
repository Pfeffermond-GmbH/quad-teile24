<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\ParcelHydration;

use Pickware\DalBundle\Association\Exception\AssociationNotLoadedException;
use Pickware\DalBundle\EntityManager;
use Pickware\ShippingBundle\Config\ConfigService;
use Pickware\ShippingBundle\CustomsInformation\Model\CountrySpecificTariffNumberCollection;
use Pickware\ShippingBundle\CustomsInformation\Model\Extension\CountrySpecificTariffNumberProductExtension;
use Pickware\ShippingBundle\Parcel\ParcelItem;
use Pickware\ShippingBundle\ParcelHydration\Processor\CreateParcelItemsProcessor;
use Pickware\ShippingBundle\ParcelHydration\Processor\DistributeDistributableLineItemPricesProcessor;
use Pickware\ShippingBundle\ParcelHydration\Processor\DistributeParentPricesProcessor;
use Pickware\ShippingBundle\ParcelHydration\Processor\FilterOrderLineItemQuantitiesProcessor;
use Pickware\ShippingBundle\ParcelHydration\Processor\FilterProductsInParcelProcessor;
use Pickware\ShippingBundle\ParcelHydration\Processor\FilterSupportedParcelItemsProcessor;
use Pickware\ShippingBundle\ParcelHydration\Processor\ParcelItemsProcessor;
use Pickware\ShippingBundle\ParcelHydration\Processor\PrioritizeComponentCustomsValuesProcessor;
use Pickware\ShippingBundle\ParcelHydration\Processor\ProcessorContext;
use Pickware\ShippingBundle\ParcelHydration\Processor\SetCustomsInformationProcessor;
use Pickware\ShippingBundle\ParcelHydration\Processor\SetCustomsValueFallbackProcessor;
use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Checkout\Cart\Price\Struct\CartPrice;
use Shopware\Core\Checkout\Order\Aggregate\OrderLineItem\OrderLineItemCollection;
use Shopware\Core\Checkout\Order\Aggregate\OrderLineItem\OrderLineItemEntity;
use Shopware\Core\Checkout\Order\OrderDefinition;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Content\Product\ProductCollection;
use Shopware\Core\Content\Product\ProductDefinition;
use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\Currency\CurrencyDefinition;
use Shopware\Core\System\Currency\CurrencyEntity;

class ParcelItemHydrator
{
    public const PRODUCT_SET_TYPE = 'pickware_product_set_jit_product_set';

    /**
     * @param ParcelItemsProcessor[] $processors
     */
    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly ConfigService $configService,
        private readonly array $processors,
    ) {}

    /**
     * We use this constructor to explicitly control the order of processors.
     * The order of processors is critical because each processor depends on previous steps
     * being completed correctly.
     */
    public static function create(
        EntityManager $entityManager,
        ConfigService $configService,
        CreateParcelItemsProcessor $createParcelItemsProcessor,
        SetCustomsInformationProcessor $setCustomsInformationProcessor,
        DistributeDistributableLineItemPricesProcessor $distributeDistributableLineItemPricesProcessor,
        SetCustomsValueFallbackProcessor $setCustomsValueFallbackProcessor,
        DistributeParentPricesProcessor $distributeParentPricesProcessor,
        PrioritizeComponentCustomsValuesProcessor $prioritizeComponentCustomsValuesProcessor,
        FilterSupportedParcelItemsProcessor $filterSupportedParcelItemsProcessor,
        FilterProductsInParcelProcessor $filterProductsInParcelProcessor,
        FilterOrderLineItemQuantitiesProcessor $filterOrderLineItemQuantitiesProcessor,
    ): self {
        return new self(
            entityManager: $entityManager,
            configService: $configService,
            processors: [
                $createParcelItemsProcessor,
                $setCustomsInformationProcessor,
                $distributeDistributableLineItemPricesProcessor,
                $setCustomsValueFallbackProcessor,
                $distributeParentPricesProcessor,
                $prioritizeComponentCustomsValuesProcessor,
                $filterSupportedParcelItemsProcessor,
                $filterProductsInParcelProcessor,
                $filterOrderLineItemQuantitiesProcessor,
            ],
        );
    }

    /**
     * @return ParcelItem[]
     */
    public function hydrateParcelItemsFromOrder(string $orderId, ParcelHydrationConfiguration $config, Context $context): array
    {
        /** @var OrderEntity $order */
        $order = $this->entityManager->getByPrimaryKey(
            OrderDefinition::class,
            $orderId,
            $context,
            [
                'currency',
                'lineItems.product',
                'lineItems.product.manufacturer',
                'lineItems.product.pickwareShippingCountrySpecificTariffNumbers',
            ],
        );

        $orderLineItems = $order->getLineItems();
        $this->attachParentProductCountrySpecificTariffNumbers($orderLineItems, $context);

        /** @var CurrencyEntity $defaultCurrency */
        $defaultCurrency = $this->entityManager->getByPrimaryKey(
            CurrencyDefinition::class,
            Defaults::CURRENCY,
            $context,
        );

        $processorContext = new ProcessorContext(
            orderNumber: $order->getOrderNumber(),
            isOrderTaxFree: $order->getTaxStatus() === CartPrice::TAX_STATE_FREE,
            orderCurrency: $order->getCurrency(),
            defaultCurrency: $defaultCurrency,
            config: $config,
            commonShippingConfig: $this->configService->getCommonShippingConfigForSalesChannel($order->getSalesChannelId()),
            shopwareContext: $context,
        );

        return $this->processOrderLineItems(
            $orderLineItems ?? throw new AssociationNotLoadedException('lineItems', $order),
            $processorContext,
        );
    }

    /**
     * @param array<string, int> $productQuantities
     * @return ParcelItem[]
     */
    public function hydrateParcelItemsFromProducts(
        array $productQuantities,
        ParcelHydrationConfiguration $config,
        string $salesChannelId,
        Context $context,
    ): array {
        /** @var ProductCollection $products */
        $products = $this->entityManager->findBy(
            ProductDefinition::class,
            ['id' => array_keys($productQuantities)],
            $context,
            [
                'manufacturer',
                CountrySpecificTariffNumberProductExtension::PROPERTY_NAME,
            ],
        );

        $orderLineItems = new OrderLineItemCollection();
        foreach ($productQuantities as $productId => $quantity) {
            $product = $products->get($productId);
            if ($product === null) {
                continue;
            }

            $orderLineItem = new OrderLineItemEntity();
            $orderLineItem->setId(Uuid::randomHex());
            $orderLineItem->setType(LineItem::PRODUCT_LINE_ITEM_TYPE);
            $orderLineItem->setQuantity($quantity);
            $orderLineItem->setLabel($product->getTranslation('name') ?? $product->getProductNumber());
            $orderLineItem->setGood(true);
            $orderLineItem->setProductId($productId);
            $orderLineItem->setProduct($product);
            $orderLineItems->add($orderLineItem);
        }
        $this->attachParentProductCountrySpecificTariffNumbers($orderLineItems, $context);

        /** @var CurrencyEntity $defaultCurrency */
        $defaultCurrency = $this->entityManager->getByPrimaryKey(
            CurrencyDefinition::class,
            Defaults::CURRENCY,
            $context,
        );

        return $this->processOrderLineItems(
            $orderLineItems,
            new ProcessorContext(
                orderNumber: '',
                isOrderTaxFree: false,
                orderCurrency: $defaultCurrency,
                defaultCurrency: $defaultCurrency,
                config: $config,
                commonShippingConfig: $this->configService->getCommonShippingConfigForSalesChannel($salesChannelId),
                shopwareContext: $context,
            ),
        );
    }

    /**
     * @return ParcelItem[]
     */
    private function processOrderLineItems(
        OrderLineItemCollection $orderLineItems,
        ProcessorContext $processorContext,
    ): array {
        $orderLineItemParcelMappings = array_values($orderLineItems->map(
            fn(OrderLineItemEntity $orderLineItem): OrderLineItemParcelMapping => new OrderLineItemParcelMapping(
                orderLineItem: $orderLineItem,
                parcelItem: null,
            ),
        ));

        foreach ($this->processors as $processor) {
            $orderLineItemParcelMappings = $processor->process($orderLineItemParcelMappings, $processorContext);
        }

        return array_values(array_map(
            fn(OrderLineItemParcelMapping $item) => $item->getParcelItem(),
            array_filter($orderLineItemParcelMappings, fn(OrderLineItemParcelMapping $item) => $item->getParcelItem() !== null),
        ));
    }

    // Shopware forbids reading the product `parent` association directly (ParentAssociationCanNotBeFetched) and
    // silently drops it when requested via a nested association path, hence the separate query.
    private function attachParentProductCountrySpecificTariffNumbers(
        ?OrderLineItemCollection $orderLineItems,
        Context $context,
    ): void {
        if ($orderLineItems === null) {
            return;
        }

        $parentProductIds = [];
        foreach ($orderLineItems as $orderLineItem) {
            $product = $orderLineItem->getProduct();
            if ($product === null || $product->getParentId() === null || $this->hasOwnCountrySpecificTariffNumbers($product)) {
                continue;
            }
            $parentProductIds[$product->getParentId()] = $product->getParentId();
        }

        if (count($parentProductIds) === 0) {
            return;
        }

        /** @var ProductCollection $parentProducts */
        $parentProducts = $this->entityManager->findBy(
            ProductDefinition::class,
            ['id' => array_values($parentProductIds)],
            $context,
            [CountrySpecificTariffNumberProductExtension::PROPERTY_NAME],
        );

        foreach ($orderLineItems as $orderLineItem) {
            $product = $orderLineItem->getProduct();
            if ($product === null || $product->getParentId() === null || $this->hasOwnCountrySpecificTariffNumbers($product)) {
                continue;
            }
            $parentProduct = $parentProducts->get($product->getParentId());
            if ($parentProduct !== null) {
                $product->setParent($parentProduct);
            }
        }
    }

    private function hasOwnCountrySpecificTariffNumbers(ProductEntity $product): bool
    {
        $tariffNumbers = $product->getExtension(CountrySpecificTariffNumberProductExtension::PROPERTY_NAME);

        return $tariffNumbers instanceof CountrySpecificTariffNumberCollection && $tariffNumbers->count() > 0;
    }
}
