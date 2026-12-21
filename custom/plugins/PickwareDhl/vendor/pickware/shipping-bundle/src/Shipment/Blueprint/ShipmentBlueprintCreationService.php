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

use DateTime;
use Pickware\DalBundle\EntityManager;
use Pickware\HttpUtils\JsonApi\JsonApiErrorSerializable;
use Pickware\MoneyBundle\Currency;
use Pickware\MoneyBundle\MoneyValue;
use Pickware\ShippingBundle\AddressCorrecting\AddressCorrectingService;
use Pickware\ShippingBundle\Carrier\AbstractCarrierAdapter;
use Pickware\ShippingBundle\Carrier\Capabilities\CashOnDeliveryCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\OrderDocumentTransmissionCapability;
use Pickware\ShippingBundle\Carrier\CarrierAdapterRegistry;
use Pickware\ShippingBundle\Carrier\Model\CarrierDefinition;
use Pickware\ShippingBundle\Carrier\Model\CarrierEntity;
use Pickware\ShippingBundle\Config\CommonShippingConfig;
use Pickware\ShippingBundle\Config\ConfigService;
use Pickware\ShippingBundle\Config\Model\ShippingMethodConfigEntity;
use Pickware\ShippingBundle\Config\ShipmentConfigurationService;
use Pickware\ShippingBundle\Notifications\NotificationService;
use Pickware\ShippingBundle\Parcel\Parcel;
use Pickware\ShippingBundle\ParcelHydration\MovementReferenceNumberCustomField;
use Pickware\ShippingBundle\ParcelHydration\ParcelHydrationConfiguration;
use Pickware\ShippingBundle\ParcelHydration\ParcelHydrator;
use Pickware\ShippingBundle\ParcelPacking\ParcelPacker;
use Pickware\ShippingBundle\Privacy\PrivacyService;
use Pickware\ShippingBundle\Privacy\RemovedFieldNode;
use Pickware\ShippingBundle\Privacy\RemovedFieldTree;
use Pickware\ShippingBundle\Shipment\Address;
use Pickware\ShippingBundle\Shipment\CashOnDeliveryEnabledNotification;
use Pickware\ShippingBundle\Shipment\CustomerReferenceConfiguration;
use Pickware\ShippingBundle\Shipment\CustomsIdentificationNumber;
use Pickware\ShippingBundle\Shipment\Fee;
use Pickware\ShippingBundle\Shipment\FeeType;
use Pickware\ShippingBundle\Shipment\Model\ShipmentCollection;
use Pickware\ShippingBundle\Shipment\Model\ShipmentEntity;
use Pickware\ShippingBundle\Shipment\Model\ShippingDirection;
use Pickware\ShippingBundle\Shipment\ShipmentBlueprint;
use Pickware\ShippingBundle\Shipment\ShipmentBlueprintCreatedEvent;
use Pickware\ShippingBundle\Shipment\ShipmentBlueprintCreationResult;
use Pickware\ShippingBundle\Shipment\ShipmentException;
use Pickware\ShopwareExtensionsBundle\OrderDelivery\OrderDeliveryCollectionExtension;
use Pickware\ShopwareExtensionsBundle\OrderTransaction\OrderTransactionCollectionExtension;
use Shopware\Core\Checkout\Customer\Aggregate\CustomerAddress\CustomerAddressDefinition;
use Shopware\Core\Checkout\Customer\Aggregate\CustomerAddress\CustomerAddressEntity;
use Shopware\Core\Checkout\Document\DocumentEntity as ShopwareDocumentEntity;
use Shopware\Core\Checkout\Document\Renderer\InvoiceRenderer;
use Shopware\Core\Checkout\Order\Aggregate\OrderTransaction\OrderTransactionCollection;
use Shopware\Core\Checkout\Order\OrderCollection;
use Shopware\Core\Checkout\Order\OrderDefinition;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Checkout\Shipping\ShippingMethodDefinition;
use Shopware\Core\Checkout\Shipping\ShippingMethodEntity;
use Shopware\Core\Framework\Context;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Throwable;

class ShipmentBlueprintCreationService
{
    public function __construct(
        private readonly ConfigService $configService,
        private readonly EntityManager $entityManager,
        private readonly ParcelHydrator $parcelHydrator,
        private readonly CarrierAdapterRegistry $carrierAdapterRegistry,
        private readonly ParcelPacker $parcelPacker,
        private readonly AddressCorrectingService $addressCorrectingService,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly NotificationService $notificationService,
        private readonly PrivacyService $privacyService,
        private readonly ShipmentConfigurationService $shipmentConfigurationService,
        private readonly CustomerReferenceResolver $customerReferenceResolver,
        private readonly CustomsIdentificationNumberResolver $customsIdentificationNumberResolver,
        private readonly ?ReturnShipmentMerchantAddressResolver $returnShipmentMerchantAddressResolver = null,
        private readonly ?FallbackMerchantAddressResolver $fallbackMerchantAddressResolver = null,
    ) {}

    public function createShipmentBlueprint(
        ShipmentBlueprintCreationRequest $request,
        Context $context,
    ): ShipmentBlueprintCreationResult {
        if ($request->orderId === null) {
            return $this->createShipmentBlueprintFromRequest(null, $request, $context);
        }

        $orders = $this->loadOrders([$request->orderId], $context);
        $order = $orders->get($request->orderId);
        if ($order === null) {
            throw ShipmentException::orderNotFound($request->orderId);
        }

        return $this->createShipmentBlueprintFromRequest($order, $request, $context);
    }

    /**
     * @param list<ShipmentBlueprintCreationRequest> $requests
     * @return list<ShipmentBlueprintCreationResult>
     */
    public function createShipmentBlueprints(array $requests, Context $context): array
    {
        if ($requests === []) {
            return [];
        }

        $orders = $this->loadOrders(
            array_values(array_unique(array_filter(array_map(
                fn(ShipmentBlueprintCreationRequest $request) => $request->orderId,
                $requests,
            )))),
            $context,
        );

        return array_map(
            function(ShipmentBlueprintCreationRequest $request) use ($orders, $context): ShipmentBlueprintCreationResult {
                $order = $request->orderId === null ? null : $orders->get($request->orderId);
                if ($request->orderId !== null && $order === null) {
                    return $this->createFailedResult(
                        $request->orderId,
                        ShipmentException::orderNotFound($request->orderId),
                    );
                }

                try {
                    return $this->createShipmentBlueprintFromRequest($order, $request, $context);
                } catch (Throwable $exception) {
                    if (!$exception instanceof JsonApiErrorSerializable) {
                        throw $exception;
                    }

                    return $this->createFailedResult($request->orderId, $exception);
                }
            },
            $requests,
        );
    }

    /**
     * @param list<string> $orderIds
     */
    private function loadOrders(array $orderIds, Context $context): OrderCollection
    {
        if ($orderIds === []) {
            return new OrderCollection();
        }

        /** @var OrderCollection $orders */
        $orders = $this->entityManager->findBy(
            OrderDefinition::class,
            [
                'id' => $orderIds,
            ],
            $context,
            [
                'orderCustomer',
                'deliveries.shippingOrderAddress.country',
                'deliveries.shippingOrderAddress.countryState',
                'deliveries.shippingMethod.pickwareShippingShippingMethodConfig.carrier',
                'currency',
                'transactions.stateMachineState',
                'pickwareShippingShipments',
                'documents.documentType',
            ],
        );

        return $orders;
    }

    private function createFailedResult(
        ?string $orderId,
        JsonApiErrorSerializable $exception,
    ): ShipmentBlueprintCreationResult {
        return new ShipmentBlueprintCreationResult(
            orderId: $orderId,
            shipmentBlueprint: new ShipmentBlueprint(),
            status: ShipmentBlueprintCreationResult::STATUS_FAILED,
            errors: [$exception->serializeToJsonApiError()],
        );
    }

    private function createShipmentBlueprintFromRequest(
        ?OrderEntity $order,
        ShipmentBlueprintCreationRequest $request,
        Context $context,
    ): ShipmentBlueprintCreationResult {
        $shipmentBlueprint = new ShipmentBlueprint();
        $salesChannelId = $order?->getSalesChannelId() ?? $request->salesChannelId;
        $orderDelivery = null;
        if ($order !== null) {
            $orderDelivery = OrderDeliveryCollectionExtension::primaryOrderDelivery($order->getDeliveries());
        }
        $commonConfig = $this->configService->getCommonShippingConfigForSalesChannel($salesChannelId);

        if ($request->shippingMethodId !== null) {
            /** @var ShippingMethodEntity|null $shippingMethod */
            $shippingMethod = $this->entityManager->findByPrimaryKey(
                ShippingMethodDefinition::class,
                $request->shippingMethodId,
                $context,
                [
                    'pickwareShippingShippingMethodConfig',
                    'pickwareShippingShippingMethodConfig.carrier',
                ],
            );
        } else {
            $shippingMethod = $orderDelivery?->getShippingMethod();
        }
        /** @var ShippingMethodConfigEntity|null $shippingMethodConfig */
        $shippingMethodConfig = $shippingMethod?->getExtension('pickwareShippingShippingMethodConfig');

        $explicitMerchantAddress = $request->senderAddress;
        if ($request->shippingDirection === ShippingDirection::Incoming) {
            $explicitMerchantAddress = $request->receiverAddress;
        }
        $usesAlternativeSenderAddress = $shippingMethodConfig?->getAddressConfiguration()->getUseAlternativeSenderAddress() === true;
        $merchantAddress = null;
        if ($explicitMerchantAddress !== null) {
            $merchantAddress = $explicitMerchantAddress->copy();
        } elseif ($usesAlternativeSenderAddress) {
            $merchantAddress = $shippingMethodConfig->getAddressConfiguration()->getAlternativeSenderAddress()->copy();
        } elseif ($request->locationMerchantAddress !== null) {
            $merchantAddress = $request->locationMerchantAddress->copy();
        } elseif ($order !== null && $request->shippingDirection === ShippingDirection::Incoming) {
            $merchantAddress = $this->returnShipmentMerchantAddressResolver?->resolveMerchantAddress(
                $order->getId(),
                $salesChannelId,
                $context,
            );
        }
        $merchantAddress ??= $this->fallbackMerchantAddressResolver?->resolveMerchantAddress(
            $salesChannelId,
            $context,
        );
        $merchantAddress ??= $commonConfig->getSenderAddress()->copy();
        if ($explicitMerchantAddress === null || !$merchantAddress->hasCustomsIdentificationNumbers()) {
            $merchantAddress->setCustomsIdentificationNumbers($this->resolveMerchantCustomsIdentificationNumbers(
                $shippingMethodConfig,
                $salesChannelId,
                $context,
            ));
        }

        $explicitCustomerAddress = $request->receiverAddress;
        if ($request->shippingDirection === ShippingDirection::Incoming) {
            $explicitCustomerAddress = $request->senderAddress;
        }
        $removedAddressField = null;
        $shopwareCustomerAddress = null;
        if ($explicitCustomerAddress === null && $request->customerAddressId !== null) {
            $shopwareCustomerAddress = $this->loadShopwareCustomerAddress($request->customerAddressId, $context);
        }
        if ($explicitCustomerAddress !== null) {
            $customerAddress = $explicitCustomerAddress->copy();
        } elseif ($shopwareCustomerAddress !== null) {
            $customerAddress = Address::fromShopwareCustomerAddress($shopwareCustomerAddress);
        } elseif ($orderDelivery !== null) {
            $customerAddress = Address::fromShopwareOrderAddress($orderDelivery->getShippingOrderAddress());
        } else {
            $customerAddress = new Address();
        }
        $customerEmail = $shopwareCustomerAddress?->getCustomer()?->getEmail() ?? $order?->getOrderCustomer()?->getEmail();
        if ($customerAddress->getEmail() === '' && $customerEmail !== null) {
            $customerAddress->setEmail($customerEmail);
        }
        $customerId = $shopwareCustomerAddress?->getCustomerId() ?? $order?->getOrderCustomer()?->getCustomerId();
        if (
            $request->shippingDirection === ShippingDirection::Outgoing
            && ($explicitCustomerAddress === null || !$customerAddress->hasCustomsIdentificationNumbers())
        ) {
            $customerAddress->setCustomsIdentificationNumbers(
                $this->customsIdentificationNumberResolver->findForReceiver(
                    $orderDelivery?->getShippingOrderAddress()?->getId(),
                    $customerId,
                    $context,
                ),
            );
        }
        $removedCustomerAddressFields = null;
        if ($order !== null && $explicitCustomerAddress !== null && $shippingMethodConfig !== null) {
            $removedCustomerAddressFields = $this->privacyService
                ->removePersonalDataFromOrderAddressUsingPrivacyConfiguration(
                    $customerAddress,
                    $order->getCustomFields(),
                    $shippingMethodConfig->getPrivacyConfiguration(),
                );
        } elseif ($orderDelivery !== null) {
            $removedCustomerAddressFields = $this->privacyService->removePersonalDataFromOrderAddress(
                $customerAddress,
                $order->getId(),
                $context,
            );
        }
        if ($removedCustomerAddressFields !== null && !$removedCustomerAddressFields->isEmpty()) {
            $removedAddressField = RemovedFieldNode::fromRemovedFields(
                $request->shippingDirection === ShippingDirection::Outgoing ? 'receiverAddress' : 'senderAddress',
                $removedCustomerAddressFields,
            );
        }

        if ($request->shippingDirection === ShippingDirection::Outgoing) {
            $shipmentBlueprint->setSenderAddress($merchantAddress);
            $shipmentBlueprint->setReceiverAddress(
                $this->addressCorrectingService->correctAddress($customerAddress),
            );
        } else {
            $shipmentBlueprint->setSenderAddress($customerAddress);
            $shipmentBlueprint->setReceiverAddress(
                $this->addressCorrectingService->correctAddress($merchantAddress),
            );
        }

        if ($shippingMethodConfig?->getAddressConfiguration()->getUseImporterOfRecordsAddress() === true) {
            $importerOfRecordsAddress = $shippingMethodConfig->getAddressConfiguration()->getImporterOfRecordsAddress()->copy();
            $importerOfRecordsAddress->setCustomsIdentificationNumbers(
                $this->customsIdentificationNumberResolver->findForImporterOfRecords(
                    $shippingMethodConfig->getId(),
                    $context,
                ),
            );
            $shipmentBlueprint->setImporterOfRecordsAddress($importerOfRecordsAddress);
        }

        $shipmentBlueprintOverride = $request->getShipmentBlueprintOverride();
        if ($shipmentBlueprintOverride !== null) {
            $this->applyShipmentBlueprintOverride(
                $shipmentBlueprint,
                $shipmentBlueprintOverride,
                $order?->getId(),
                $shippingMethod,
                $request->shippingDirection,
                $commonConfig,
                $context,
            );
        } elseif ($shippingMethodConfig && $shippingMethodConfig->getCarrier()->isActive()) {
            $carrierTechnicalName = $shippingMethodConfig->getCarrier()->getTechnicalName();
            $isIncomingShipment = $request->shippingDirection === ShippingDirection::Incoming;
            if (!$isIncomingShipment || $this->carrierAdapterRegistry->hasReturnShipmentCapability($carrierTechnicalName)) {
                $shipmentBlueprint->setCarrierTechnicalName($carrierTechnicalName);
                $shipmentBlueprint->setShipmentConfig(
                    $this->shipmentConfigurationService->getShipmentConfigurationForOrder(
                        $shippingMethodConfig,
                        $order?->getId(),
                        $isIncomingShipment,
                        $context,
                        $shipmentBlueprint->getReceiverAddress(),
                        $commonConfig,
                    ),
                );
            }
        }

        $parcel = new Parcel();
        $productQuantities = $request->itemSelection->getProductQuantities();
        if ($order === null && $productQuantities !== null) {
            $parcel = $this->parcelHydrator->hydrateParcelFromProducts(
                productQuantities: $productQuantities,
                config: new ParcelHydrationConfiguration(
                    filterProducts: null,
                    destinationCountryIsoCode: $shipmentBlueprint->getReceiverAddress()->getCountryIso() ?: null,
                ),
                salesChannelId: $salesChannelId,
                context: $context,
            );
        }
        if ($order !== null) {
            $parcel = $this->parcelHydrator->hydrateParcelFromOrder(
                orderId: $order->getId(),
                config: new ParcelHydrationConfiguration(
                    filterProducts: null,
                    orderLineItemQuantities: $request->itemSelection->getOrderLineItemQuantities(),
                    destinationCountryIsoCode: $shipmentBlueprint->getReceiverAddress()->getCountryIso() ?: null,
                ),
                context: $context,
            );
            $this->assignOrderInformation($shipmentBlueprint, $order);
        }
        $commonConfig->assignCustomsInformationToShipmentBlueprint($shipmentBlueprint);

        $carrierAdapter = null;
        if ($shipmentBlueprint->getCarrierTechnicalName()) {
            $carrierAdapter = $this->carrierAdapterRegistry->getCarrierAdapterByTechnicalName(
                $shipmentBlueprint->getCarrierTechnicalName(),
            );
        }
        if (
            $order !== null
            && $shippingMethodConfig !== null
            && $request->shippingDirection === ShippingDirection::Outgoing
            && $carrierAdapter instanceof OrderDocumentTransmissionCapability
        ) {
            $shipmentBlueprint->setOrderDocumentIds(
                $this->selectOrderDocumentIdsToTransmit($order, $shippingMethodConfig, $carrierAdapter),
            );
        }
        $parcels = $this->repackParcels(
            $parcel,
            $request->skipParcelRepacking,
            $shippingMethodConfig,
        );

        if (
            $order !== null
            && $request->getCarrierServices()->cashOnDelivery !== null
            && $carrierAdapter instanceof CashOnDeliveryCapability
            && in_array(AbstractCarrierAdapter::CAPABILITY_CASH_ON_DELIVERY, $carrierAdapter->getCapabilities(), true)
            && $this->checkPaymentMethodsAreCashOnDeliveryEnabled(
                $order->getTransactions(),
                $commonConfig->getCashOnDeliveryPaymentMethodIds(),
            )
        ) {
            $noCashOnDeliveryLabelExists = $this->checkNoCashOnDeliveryLabelsExistForOrder(
                $this->getShipmentsForOrder($order),
            );
            if ($noCashOnDeliveryLabelExists) {
                $shipmentConfig = $shipmentBlueprint->getShipmentConfig();
                $carrierAdapter->enableCashOnDeliveryInShipmentConfig(
                    $shipmentConfig,
                    new MoneyValue(
                        $order->getAmountTotal(),
                        new Currency($order->getCurrency()->getIsoCode()),
                    ),
                );
                $shipmentBlueprint->setShipmentConfig($shipmentConfig);

                if (count($parcels) >= 2) {
                    $parcels = [$parcel];
                    $this->notificationService->emit(CashOnDeliveryEnabledNotification::parcelPackingSkipped(
                        orderNumber: $order->getOrderNumber(),
                    ));
                }
            } else {
                $this->notificationService->emit(
                    CashOnDeliveryEnabledNotification::cashOnDeliveryLabelAlreadyExists(
                        orderNumber: $order->getOrderNumber(),
                    ),
                );
            }
        }

        $customerReferenceConfiguration = new CustomerReferenceConfiguration();
        if ($shippingMethodConfig !== null) {
            $customerReferenceConfiguration = $shippingMethodConfig->getCustomerReferenceConfiguration();
        }
        $shipmentBlueprint->setParcels($parcels);
        $this->customerReferenceResolver->assignCustomerReferences(
            $shipmentBlueprint,
            $customerReferenceConfiguration,
            $order?->getOrderNumber(),
            $order?->getCustomFields(),
            $carrierAdapter?->getMaxCustomerReferenceLength(),
        );
        if ($order !== null) {
            $this->eventDispatcher->dispatch(
                new ShipmentBlueprintCreatedEvent($shipmentBlueprint, $order->getId(), $context),
                ShipmentBlueprintCreatedEvent::EVENT_NAME,
            );
        }

        return new ShipmentBlueprintCreationResult(
            orderId: $order?->getId(),
            shipmentBlueprint: $shipmentBlueprint,
            removedFields: $removedAddressField === null ? null : new RemovedFieldTree($removedAddressField),
        );
    }

    private function assignOrderInformation(ShipmentBlueprint $shipmentBlueprint, OrderEntity $order): void
    {
        $customFields = $order->getCustomFields();
        $shipmentBlueprint->setMovementReferenceNumber(
            $customFields[MovementReferenceNumberCustomField::TECHNICAL_NAME] ?? null,
        );

        if ($order->getCurrency()) {
            $shipmentBlueprint->addFee(new Fee(
                type: FeeType::ShippingCosts,
                amount: new MoneyValue(
                    $order->getShippingTotal(),
                    new Currency($order->getCurrency()->getIsoCode()),
                ),
            ));
        }

        $invoices = $order->getDocuments()->filter(
            fn(ShopwareDocumentEntity $document) => $document->getDocumentType()->getTechnicalName() === InvoiceRenderer::TYPE,
        );
        $invoices->sort(
            function(ShopwareDocumentEntity $a, ShopwareDocumentEntity $b) {
                if ($a->getCreatedAt() === $b->getCreatedAt()) {
                    return 0;
                }

                return $a->getCreatedAt()->getTimestamp() > $b->getCreatedAt()->getTimestamp() ? -1 : 1;
            },
        );
        $invoice = $invoices->first();
        if ($invoice) {
            $invoiceConfig = $invoice->getConfig();
            $shipmentBlueprint->setInvoiceNumber(
                $invoiceConfig['custom']['invoiceNumber'] ?? $invoiceConfig['documentNumber'] ?? null,
            );
            $documentDate = $invoiceConfig['documentDate'] ?? null;
            // Carriers need an invoice date whenever an invoice number is set, so fall back to the creation date.
            $invoiceDate = $documentDate !== null ? new DateTime($documentDate) : $invoice->getCreatedAt();
            $shipmentBlueprint->setInvoiceDate($invoiceDate?->format('Y-m-d'));
        }
    }

    /**
     * @return list<string>
     */
    private function selectOrderDocumentIdsToTransmit(
        OrderEntity $order,
        ShippingMethodConfigEntity $shippingMethodConfig,
        OrderDocumentTransmissionCapability $carrierAdapter,
    ): array {
        $documentTypeTechnicalNames = array_intersect(
            $shippingMethodConfig->getOrderDocumentTransmissionConfiguration()->getDocumentTypeTechnicalNames(),
            $carrierAdapter->getTransmittableOrderDocumentTypeTechnicalNames(),
        );

        return array_values($order->getDocuments()->filter(
            fn(ShopwareDocumentEntity $document) => in_array(
                $document->getDocumentType()->getTechnicalName(),
                $documentTypeTechnicalNames,
                true,
            ),
        )->getIds());
    }

    private function loadShopwareCustomerAddress(string $customerAddressId, Context $context): CustomerAddressEntity
    {
        /** @var CustomerAddressEntity|null $customerAddress */
        $customerAddress = $this->entityManager->findByPrimaryKey(
            CustomerAddressDefinition::class,
            $customerAddressId,
            $context,
            [
                'country',
                'countryState',
                'customer',
            ],
        );
        if ($customerAddress === null) {
            throw ShipmentException::customerAddressNotFound($customerAddressId);
        }

        return $customerAddress;
    }

    /**
     * @return list<CustomsIdentificationNumber>
     */
    private function resolveMerchantCustomsIdentificationNumbers(
        ?ShippingMethodConfigEntity $shippingMethodConfig,
        string $salesChannelId,
        Context $context,
    ): array {
        if ($shippingMethodConfig?->getAddressConfiguration()->getUseAlternativeSenderAddress() === true) {
            $alternativeSenderNumbers = $this->customsIdentificationNumberResolver->findForAlternativeSender(
                $shippingMethodConfig->getId(),
                $context,
            );
            if ($alternativeSenderNumbers !== []) {
                return $alternativeSenderNumbers;
            }
        }

        return $this->customsIdentificationNumberResolver->findForSender($salesChannelId, $context);
    }

    private function applyShipmentBlueprintOverride(
        ShipmentBlueprint $shipmentBlueprint,
        ShipmentBlueprintOverride $shipmentBlueprintOverride,
        ?string $orderId,
        ?ShippingMethodEntity $shippingMethod,
        ShippingDirection $shippingDirection,
        CommonShippingConfig $commonConfig,
        Context $context,
    ): void {
        /** @var CarrierEntity|null $carrier */
        $carrier = $this->entityManager->findByPrimaryKey(
            CarrierDefinition::class,
            $shipmentBlueprintOverride->getCarrierTechnicalName(),
            $context,
        );
        if ($carrier === null) {
            throw ShipmentException::carrierNotFound($shipmentBlueprintOverride->getCarrierTechnicalName());
        }
        if (!$carrier->isActive()) {
            throw ShipmentException::carrierNotActivated($carrier);
        }
        if (
            $shippingDirection === ShippingDirection::Incoming
            && !$this->carrierAdapterRegistry->hasReturnShipmentCapability($carrier->getTechnicalName())
        ) {
            throw ShipmentException::carrierDoesNotSupportReturnShipments($carrier->getTechnicalName());
        }

        $shipmentBlueprint->setCarrierTechnicalName($carrier->getTechnicalName());
        $shipmentBlueprint->setShipmentConfig(
            $this->shipmentConfigurationService->getShipmentConfigurationForConfigDescription(
                $carrier->getShipmentConfigOptions(),
                [
                    // Kept in the shipment config by the ShippingMethodConfigUpdater for the carriers that need it
                    'shippingMethodTechnicalName' => $shippingMethod?->getTechnicalName(),
                    ...$shipmentBlueprintOverride->getShipmentConfig(),
                ],
                $orderId,
                $shipmentBlueprint->getReceiverAddress(),
                $context,
                $commonConfig,
            ),
        );
    }

    /**
     * @param string[] $codEnabledPaymentMethodIds
     */
    private function checkPaymentMethodsAreCashOnDeliveryEnabled(
        OrderTransactionCollection $orderTransactions,
        array $codEnabledPaymentMethodIds,
    ): bool {
        $primaryOrderTransaction = OrderTransactionCollectionExtension::getPrimaryOrderTransaction($orderTransactions);
        if (!$primaryOrderTransaction) {
            return false;
        }

        return in_array($primaryOrderTransaction->getPaymentMethodId(), $codEnabledPaymentMethodIds);
    }

    private function checkNoCashOnDeliveryLabelsExistForOrder(ShipmentCollection $orderShipments): bool
    {
        return $orderShipments->reduce(
            fn(bool $carry, ShipmentEntity $item) =>
                $carry
                && (
                    $item->isCancelled() || !$item->getCashOnDeliveryEnabled()
                ),
            true,
        );
    }

    private function getShipmentsForOrder(OrderEntity $order): ShipmentCollection
    {
        /** @var ShipmentCollection $shipments */
        $shipments = $order->getExtension('pickwareShippingShipments');

        return $shipments;
    }

    /**
     * @return list<Parcel>
     */
    private function repackParcels(
        Parcel $parcel,
        bool $skipParcelRepacking,
        ?ShippingMethodConfigEntity $shippingMethodConfig = null,
    ): array {
        if ($shippingMethodConfig) {
            $parcelPackingConfig = $shippingMethodConfig->getParcelPackingConfiguration();
            $parcel->setDimensions($parcelPackingConfig->getDefaultBoxDimensions());
            if ($skipParcelRepacking) {
                $parcelPackingConfig = $parcelPackingConfig->createCopy();
                $parcelPackingConfig->setMaxParcelWeight(null);
            }
            $parcels = $this->parcelPacker->repackParcel(
                $parcel,
                $parcelPackingConfig,
            );
        } else {
            $parcels = [$parcel];
        }

        return $parcels;
    }
}
