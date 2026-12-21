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

use LogicException;
use Pickware\DalBundle\Association\Exception\AssociationNotLoadedException;
use Pickware\DalBundle\EntityCollectionExtension;
use Pickware\DalBundle\EntityManager;
use Pickware\HttpUtils\JsonApi\JsonApiError;
use Pickware\HttpUtils\JsonApi\JsonApiErrorSerializable;
use Pickware\PhpStandardLibrary\Json\Json;
use Pickware\ShippingBundle\Carrier\Capabilities\CashOnDeliveryCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\MultiTrackingCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\SupportsOrderLessShipments;
use Pickware\ShippingBundle\Carrier\CarrierAdapterRegistry;
use Pickware\ShippingBundle\Carrier\Model\CarrierDefinition;
use Pickware\ShippingBundle\Carrier\Model\CarrierEntity;
use Pickware\ShippingBundle\Config\ConfigService;
use Pickware\ShippingBundle\CustomsInformation\ShipmentBlueprintCustomsInformationCompleter;
use Pickware\ShippingBundle\Flow\ShippingLabelCreatedFlowDispatcher;
use Pickware\ShippingBundle\Shipment\Blueprint\ShipmentBlueprintCreationRequest;
use Pickware\ShippingBundle\Shipment\Blueprint\ShipmentBlueprintCreationRequestCarrierServices;
use Pickware\ShippingBundle\Shipment\Blueprint\ShipmentBlueprintCreationRequestItemSelection;
use Pickware\ShippingBundle\Shipment\Blueprint\ShipmentBlueprintCreationService;
use Pickware\ShippingBundle\Shipment\Model\ShipmentDefinition;
use Pickware\ShippingBundle\Shipment\Model\ShipmentEntity;
use Pickware\ShippingBundle\Shipment\Model\ShippingDirection;
use Pickware\ShippingBundle\Shipment\Model\TrackingCodeEntity;
use Pickware\ShippingBundle\Shipment\Telemetry\ShippingLabelTelemetry;
use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Checkout\Order\Aggregate\OrderLineItem\OrderLineItemEntity;
use Shopware\Core\Checkout\Order\OrderCollection;
use Shopware\Core\Checkout\Order\OrderDefinition;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Content\Product\State;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Throwable;

class ShipmentService
{
    public function __construct(
        private readonly ConfigService $configService,
        private readonly EntityManager $entityManager,
        private readonly CarrierAdapterRegistry $carrierAdapterRegistry,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly ShipmentTrackingCodeUpdater $shipmentTrackingCodeUpdater,
        private readonly ShipmentBlueprintCreationService $shipmentBlueprintCreationService,
        private readonly ShipmentBlueprintCustomsInformationCompleter $shipmentBlueprintCustomsInformationCompleter,
        private readonly ShippingLabelCreatedFlowDispatcher $shippingLabelCreatedFlowDispatcher,
    ) {}

    public function createShipment(ShipmentCreationRequest $request, Context $context): ShipmentCreationResult
    {
        $shipmentId = $request->shipmentId ?? Uuid::randomHex();
        $shipmentPayload = $this->createShipmentPayload($request, $shipmentId);
        $operationResult = $this->registerShipments(
            [$shipmentPayload],
            $request->shippingDirection,
            $context,
        );
        if ($request->shippingDirection === ShippingDirection::Outgoing) {
            $this->finalizeOutgoingShipments([$shipmentId => $request->shipmentBlueprint], $operationResult, $context);
        }

        return new ShipmentCreationResult(
            shipmentId: $shipmentId,
            operationResult: $operationResult->createResultSetForShipment($shipmentId),
        );
    }

    /**
     * Repeats what the creation of a shipment does after the carrier registered it, for a creation that was interrupted
     * in between.
     */
    public function finalizeShipment(string $shipmentId, Context $context): void
    {
        // Runs no flows: a retry of a creation that already completed lands here too, and would run them a second time
        /** @var ShipmentEntity $shipment */
        $shipment = $this->entityManager->getByPrimaryKey(ShipmentDefinition::class, $shipmentId, $context);
        if ($shipment->getIsReturnShipment()) {
            $this->finalizeSuccessfulIncomingShipments([$shipmentId], $context);
        } else {
            $this->finalizeSuccessfulOutgoingShipments([$shipmentId => $shipment->getShipmentBlueprint()], $context);
        }
    }

    public function assignShipmentToOrder(string $shipmentId, string $orderId, Context $context): void
    {
        $this->assignShipmentToOrderWithoutFlows($shipmentId, $orderId, $context);
        // Flows run after the commit, so a failing flow action cannot roll back the assignment
        $this->shippingLabelCreatedFlowDispatcher->dispatchForShipments([$shipmentId], $context);
    }

    /**
     * For a caller that assigns inside its own transaction and runs the flows after its commit.
     */
    public function assignShipmentToOrderWithoutFlows(string $shipmentId, string $orderId, Context $context): void
    {
        $this->entityManager->runInTransactionWithRetry(function() use ($shipmentId, $orderId, $context): void {
            $this->entityManager->lockPessimistically(ShipmentDefinition::class, ['id' => $shipmentId], $context);
            /** @var ShipmentEntity|null $shipment */
            $shipment = $this->entityManager->findByPrimaryKey(
                ShipmentDefinition::class,
                $shipmentId,
                $context,
                ['orders'],
            );
            if ($shipment === null) {
                throw ShipmentOrderAssignmentValidationException::shipmentNotFound($shipmentId);
            }
            if ($shipment->isCancelled()) {
                throw ShipmentOrderAssignmentValidationException::shipmentCancelled($shipmentId);
            }
            if ($shipment->getOrders()->count() > 0) {
                throw ShipmentOrderAssignmentValidationException::shipmentAlreadyAssignedToOrder($shipmentId);
            }
            /** @var OrderEntity|null $order */
            $order = $this->entityManager->findByPrimaryKey(OrderDefinition::class, $orderId, $context);
            if ($order === null) {
                throw ShipmentOrderAssignmentValidationException::orderNotFound($orderId);
            }

            $this->entityManager->update(
                ShipmentDefinition::class,
                [
                    [
                        'id' => $shipmentId,
                        'orders' => [['id' => $orderId]],
                        'salesChannelId' => $order->getSalesChannelId(),
                    ],
                ],
                $context,
            );

            $this->finalizeShipment($shipmentId, $context);
        });
    }

    /**
     * @param list<ShipmentCreationRequest> $requests
     * @return list<ShipmentCreationResult>
     */
    public function createShipments(array $requests, Context $context): array
    {
        if ($requests === []) {
            return [];
        }

        $shipmentIds = [];
        $shipmentIdsByIndex = [];
        foreach ($requests as $index => $request) {
            $shipmentId = $request->shipmentId ?? Uuid::randomHex();
            if (isset($shipmentIds[$shipmentId])) {
                throw new LogicException(sprintf('Shipment ID "%s" occurs more than once.', $shipmentId));
            }
            $shipmentIds[$shipmentId] = true;
            $shipmentIdsByIndex[$index] = $shipmentId;
        }

        $orderIds = array_values(array_unique(array_filter(array_map(
            fn(ShipmentCreationRequest $request) => $request->orderId,
            $requests,
        ))));
        $orders = new OrderCollection();
        if ($orderIds !== []) {
            /** @var OrderCollection $orders */
            $orders = $this->entityManager->findBy(OrderDefinition::class, ['id' => $orderIds], $context);
        }

        $results = [];
        $groups = [];
        foreach ($requests as $index => $request) {
            $shipmentId = $shipmentIdsByIndex[$index];
            $order = $request->orderId === null ? null : $orders->get($request->orderId);
            if ($request->orderId !== null && $order === null) {
                $results[$index] = $this->createFailedShipmentCreationResult(
                    $shipmentId,
                    ShipmentException::orderNotFound($request->orderId),
                );

                continue;
            }

            $carrierTechnicalName = $request->shipmentBlueprint->getCarrierTechnicalName();
            if ($carrierTechnicalName === null) {
                $results[$index] = $this->createFailedShipmentCreationResult(
                    $shipmentId,
                    ShipmentException::carrierNotSelected(),
                );

                continue;
            }

            $salesChannelId = $request->salesChannelId ?? $order?->getSalesChannelId();
            $groups[$request->shippingDirection->value][$carrierTechnicalName][$salesChannelId][] = [
                'index' => $index,
                'shipmentId' => $shipmentId,
                'shipmentBlueprint' => $request->shipmentBlueprint,
                'payload' => $this->createShipmentPayload($request, $shipmentId),
            ];
        }

        foreach ($groups as $directionValue => $groupsByCarrier) {
            $shippingDirection = ShippingDirection::from($directionValue);
            foreach ($groupsByCarrier as $carrierTechnicalName => $groupsBySalesChannel) {
                /** @var CarrierEntity $carrier */
                $carrier = $this->entityManager->getByPrimaryKey(
                    CarrierDefinition::class,
                    $carrierTechnicalName,
                    $context,
                );
                foreach ($groupsBySalesChannel as $group) {
                    foreach (array_chunk($group, max(1, $carrier->getBatchSize())) as $batch) {
                        $shipmentPayloads = array_column($batch, 'payload');
                        try {
                            $operationResult = $this->registerShipments(
                                $shipmentPayloads,
                                $shippingDirection,
                                $context,
                                convertCarrierExceptionsToFailedResult: true,
                            );
                        } catch (Throwable $exception) {
                            if (!$exception instanceof JsonApiErrorSerializable) {
                                throw $exception;
                            }

                            foreach ($batch as $item) {
                                $results[$item['index']] = $this->createFailedShipmentCreationResult(
                                    $item['shipmentId'],
                                    $exception,
                                );
                            }

                            continue;
                        }

                        if ($shippingDirection === ShippingDirection::Outgoing) {
                            $this->finalizeOutgoingShipments(
                                array_column($batch, 'shipmentBlueprint', 'shipmentId'),
                                $operationResult,
                                $context,
                            );
                        }

                        foreach ($batch as $item) {
                            $results[$item['index']] = new ShipmentCreationResult(
                                shipmentId: $item['shipmentId'],
                                operationResult: $operationResult->createResultSetForShipment($item['shipmentId']),
                            );
                        }
                    }
                }
            }
        }
        ksort($results);

        return array_values($results);
    }

    /**
     * @param list<array{productId: string, quantity: int}>|null $productsInParcel
     */
    public function createShipmentBlueprintForOrder(
        string $orderId,
        ShipmentBlueprintCreationConfiguration $shipmentBlueprintCreationConfiguration,
        ?array $productsInParcel,
        Context $context,
    ): ShipmentBlueprintCreationResult {
        $orders = $productsInParcel === null ? new OrderCollection() : $this->loadOrdersForLegacyProductSelection(
            [$orderId],
            $context,
        );

        return $this->shipmentBlueprintCreationService->createShipmentBlueprint(
            (new ShipmentBlueprintCreationRequest(
                orderId: $orderId,
                shippingDirection: ShippingDirection::Outgoing,
                itemSelection: $this->createItemSelectionForProductsInParcel(
                    $orders->get($orderId),
                    $productsInParcel,
                ),
                shippingMethodId: $shipmentBlueprintCreationConfiguration->getShippingMethodId(),
                skipParcelRepacking: $shipmentBlueprintCreationConfiguration->getSkipParcelRepacking() === true,
            ))->withCarrierServices(
                ShipmentBlueprintCreationRequestCarrierServices::cashOnDelivery(),
            ),
            $context,
        );
    }

    /**
     * @param list<ShipmentBlueprintCreationItem> $shipmentBlueprintCreationItems
     * @return ShipmentBlueprintCreationResult[]
     */
    public function createShipmentBlueprintsForOrders(
        array $shipmentBlueprintCreationItems,
        Context $context,
    ): array {
        $orders = $this->loadOrdersForLegacyProductSelection(
            array_values(array_unique(array_map(
                fn(ShipmentBlueprintCreationItem $item) => $item->orderId,
                array_filter(
                    $shipmentBlueprintCreationItems,
                    fn(ShipmentBlueprintCreationItem $item) => $item->productsInParcel !== null,
                ),
            ))),
            $context,
        );

        return $this->shipmentBlueprintCreationService->createShipmentBlueprints(
            array_map(
                fn(ShipmentBlueprintCreationItem $item) => (new ShipmentBlueprintCreationRequest(
                    orderId: $item->orderId,
                    shippingDirection: ShippingDirection::Outgoing,
                    itemSelection: $this->createItemSelectionForProductsInParcel(
                        $orders->get($item->orderId),
                        $item->productsInParcel,
                    ),
                    shippingMethodId: $item->configuration->getShippingMethodId(),
                    skipParcelRepacking: $item->configuration->getSkipParcelRepacking() === true,
                ))
                    ->withCarrierServices(ShipmentBlueprintCreationRequestCarrierServices::cashOnDelivery())
                    ->withShipmentBlueprintOverride($item->shipmentBlueprintOverride),
                $shipmentBlueprintCreationItems,
            ),
            $context,
        );
    }

    /**
     * @param array<string, mixed> $shipmentPayload
     */
    public function createShipmentForOrder(
        ShipmentBlueprint $shipmentBlueprint,
        string $orderId,
        Context $context,
        array $shipmentPayload = [],
    ): ShipmentsOperationResultSet {
        return $this->createShipment(
            new ShipmentCreationRequest(
                orderId: $orderId,
                shipmentBlueprint: $shipmentBlueprint,
                shippingDirection: ShippingDirection::Outgoing,
                shipmentId: $shipmentPayload['id'] ?? null,
            ),
            $context,
        )->operationResult;
    }

    /**
     * @param list<array<string, mixed>> $shipmentPayloads
     * @return array{
     *     successfullyOrPartlySuccessfullyProcessedShipmentIds: list<string>,
     *     shipmentsOperationResultsWithOrderNumber: list<array{
     *         orderId: string,
     *         orderNumber: string|null,
     *         shipmentOperationResult: ShipmentsOperationResult
     *     }>
     * }
     */
    public function createShipmentsForOrders(
        array $shipmentPayloads,
        Context $context,
    ): array {
        $requests = array_map(
            fn(array $shipmentPayload) => new ShipmentCreationRequest(
                orderId: $shipmentPayload['orders'][0]['id'],
                shipmentBlueprint: $shipmentPayload['shipmentBlueprint'],
                shippingDirection: ShippingDirection::Outgoing,
                shipmentId: $shipmentPayload['id'] ?? null,
            ),
            $shipmentPayloads,
        );
        $results = $this->createShipments($requests, $context);
        $orderIds = array_values(array_unique(array_map(
            fn(ShipmentCreationRequest $request) => $request->orderId,
            $requests,
        )));
        /** @var OrderCollection $orders */
        $orders = $this->entityManager->findBy(
            OrderDefinition::class,
            [
                'id' => $orderIds,
            ],
            $context,
        );

        $successfullyOrPartlySuccessfullyProcessedShipmentIds = [];
        $shipmentsOperationResultsWithOrderNumberByContent = [];
        foreach ($results as $index => $result) {
            $orderId = $requests[$index]->orderId;
            $successfullyOrPartlySuccessfullyProcessedShipmentIds = array_merge(
                $successfullyOrPartlySuccessfullyProcessedShipmentIds,
                $result->operationResult->getSuccessfullyOrPartlySuccessfullyProcessedShipmentIds(),
            );
            foreach ($result->operationResult->getShipmentsOperationResults() as $shipmentOperationResult) {
                $operationResultContent = $shipmentOperationResult->jsonSerialize();
                unset($operationResultContent['processedShipmentIds']);
                $operationResultContentKey = Json::stringify($operationResultContent);
                $existingOperationResultWithOrderNumber = $shipmentsOperationResultsWithOrderNumberByContent[$operationResultContentKey] ?? null;
                if ($existingOperationResultWithOrderNumber !== null) {
                    $existingOperationResult = $existingOperationResultWithOrderNumber['shipmentOperationResult'];
                    $existingOperationResultWithOrderNumber['shipmentOperationResult'] = $existingOperationResult
                        ->createCopyForProcessedShipmentIds(array_values(array_unique([
                            ...$existingOperationResult->getProcessedShipmentIds(),
                            ...$shipmentOperationResult->getProcessedShipmentIds(),
                        ])));
                    $shipmentsOperationResultsWithOrderNumberByContent[$operationResultContentKey] = $existingOperationResultWithOrderNumber;

                    continue;
                }

                $shipmentsOperationResultsWithOrderNumberByContent[$operationResultContentKey] = [
                    'orderId' => $orderId,
                    'orderNumber' => $orders->get($orderId)?->getOrderNumber(),
                    'shipmentOperationResult' => $shipmentOperationResult,
                ];
            }
        }

        return [
            'successfullyOrPartlySuccessfullyProcessedShipmentIds' => array_values(array_unique(
                $successfullyOrPartlySuccessfullyProcessedShipmentIds,
            )),
            'shipmentsOperationResultsWithOrderNumber' => array_values($shipmentsOperationResultsWithOrderNumberByContent),
        ];
    }

    public function createReturnShipmentBlueprintForOrder(
        string $orderId,
        ShipmentBlueprintCreationConfiguration $shipmentBlueprintCreationConfiguration,
        Context $context,
    ): ShipmentBlueprintCreationResult {
        return $this->shipmentBlueprintCreationService->createShipmentBlueprint(
            (new ShipmentBlueprintCreationRequest(
                orderId: $orderId,
                shippingDirection: ShippingDirection::Incoming,
                itemSelection: ShipmentBlueprintCreationRequestItemSelection::all(),
                shippingMethodId: $shipmentBlueprintCreationConfiguration->getShippingMethodId(),
                skipParcelRepacking: $shipmentBlueprintCreationConfiguration->getSkipParcelRepacking() === true,
            ))->withCarrierServices(
                ShipmentBlueprintCreationRequestCarrierServices::cashOnDelivery(),
            ),
            $context,
        );
    }

    /**
     * @param array<string, mixed> $shipmentPayload
     */
    public function createReturnShipmentForOrder(
        ShipmentBlueprint $shipmentBlueprint,
        string $orderId,
        Context $context,
        array $shipmentPayload = [],
    ): ShipmentsOperationResultSet {
        return $this->createShipment(
            new ShipmentCreationRequest(
                orderId: $orderId,
                shipmentBlueprint: $shipmentBlueprint,
                shippingDirection: ShippingDirection::Incoming,
                shipmentId: $shipmentPayload['id'] ?? null,
            ),
            $context,
        )->operationResult;
    }

    /**
     * @return string[]
     */
    public function getTrackingUrlsForShipment(string $shipmentId, Context $context): array
    {
        /** @var ShipmentEntity $shipment */
        $shipment = $this->entityManager->findByPrimaryKey(ShipmentDefinition::class, $shipmentId, $context, [
            'trackingCodes',
        ]);
        $trackingCodes = $shipment->getTrackingCodes();

        if ($trackingCodes->count() === 0) {
            return [];
        }
        if ($trackingCodes->count() === 1 && $trackingCodes->first()->getTrackingUrl() !== null) {
            return [$trackingCodes->first()->getTrackingUrl()];
        }
        $carrierAdapter = $this->carrierAdapterRegistry->getCarrierAdapterByTechnicalName(
            $shipment->getCarrierTechnicalName(),
        );
        if ($carrierAdapter instanceof MultiTrackingCapability) {
            $trackingCodeIds = EntityCollectionExtension::getField($shipment->getTrackingCodes(), 'id');

            return [$carrierAdapter->generateTrackingUrlForTrackingCodes($trackingCodeIds, $context)];
        }

        return array_values(array_filter($trackingCodes->map(fn(TrackingCodeEntity $trackingCodeEntity) => $trackingCodeEntity->getTrackingUrl())));
    }

    public function cancelShipment(string $shipmentId, Context $context): ShipmentsOperationResultSet
    {
        /** @var ShipmentEntity $shipment */
        $shipment = $this->entityManager->getByPrimaryKey(ShipmentDefinition::class, $shipmentId, $context, [
            'carrier',
            'salesChannel',
        ]);

        $carrierConfiguration = $this->configService->getConfigForSalesChannel(
            $shipment->getCarrier()->getConfigDomain(),
            $shipment->getSalesChannelId(),
        );

        $methodName = '';
        if ($shipment->getIsReturnShipment()) {
            $returnCancellationCapability = $this->carrierAdapterRegistry->getReturnShipmentCancellationCapability(
                $shipment->getCarrierTechnicalName(),
            );
            $result = $returnCancellationCapability->cancelReturnShipments([$shipment->getId()], $carrierConfiguration, $context);
            $methodName = 'cancelReturnShipments';
        } else {
            $cancellationCapability = $this->carrierAdapterRegistry->getCancellationCapability(
                $shipment->getCarrierTechnicalName(),
            );
            $result = $cancellationCapability->cancelShipments([$shipment->getId()], $carrierConfiguration, $context);
            $methodName = 'cancelShipments';
        }
        if (!$result->didProcessAllShipments([$shipment->getId()])) {
            throw new LogicException(sprintf(
                'Implementation of method %s for carrier "%s" did not process every passed ' .
                'shipment. Please make sure that the method returns a %s that in ' .
                'total includes every passed shipment at least once.',
                $methodName,
                $shipment->getCarrier()->getTechnicalName(),
                ShipmentsOperationResultSet::class,
            ));
        }

        $resultForShipment = $result->getResultForShipment($shipment->getId());
        if ($resultForShipment !== ShipmentsOperationResultSet::RESULT_SUCCESSFUL) {
            return $result;
        }

        $shipmentPayload = [
            'id' => $shipment->getId(),
            'cancelled' => true,
        ];
        $this->entityManager->update(ShipmentDefinition::class, [$shipmentPayload], $context);

        if ($shipment->getIsReturnShipment()) {
            $this->shipmentTrackingCodeUpdater->copyReturnTrackingCodesOfShipmentsToOrders([$shipment->getId()], $context);
            $this->eventDispatcher->dispatch(new ReturnShipmentsChangedEvent([$shipment->getId()], $context));
        } else {
            $this->shipmentTrackingCodeUpdater->copyTrackingCodesOfShipmentsToOrders([$shipment->getId()], $context);
        }

        return $result;
    }

    private function hasEnclosedReturnLabel(ShipmentBlueprint $shipmentBlueprint): bool
    {
        return $shipmentBlueprint->getShipmentConfig()['enclosedReturnLabel'] ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    private function createShipmentPayload(ShipmentCreationRequest $request, string $shipmentId): array
    {
        $shipmentPayload = [
            'id' => $shipmentId,
            'orders' => $request->orderId === null ? [] : [['id' => $request->orderId]],
            'shipmentBlueprint' => $request->shipmentBlueprint,
            'isReturnShipment' => $request->shippingDirection === ShippingDirection::Incoming,
        ];
        if ($request->salesChannelId !== null) {
            $shipmentPayload['salesChannelId'] = $request->salesChannelId;
        }

        return $shipmentPayload;
    }

    /**
     * @param array<string, ShipmentBlueprint> $shipmentBlueprintsByShipmentId
     */
    private function finalizeOutgoingShipments(
        array $shipmentBlueprintsByShipmentId,
        ShipmentsOperationResultSet $operationResult,
        Context $context,
    ): void {
        $shipmentIds = array_keys($shipmentBlueprintsByShipmentId);
        $fullyFailedShipmentIds = array_values(array_filter(
            $shipmentIds,
            fn(string $shipmentId) => $operationResult->getResultForShipment($shipmentId) === ShipmentsOperationResultSet::RESULT_NONE_SUCCESSFUL,
        ));
        if ($fullyFailedShipmentIds !== []) {
            $this->entityManager->delete(ShipmentDefinition::class, $fullyFailedShipmentIds, $context);
        }

        $successfulShipmentIds = array_values(array_intersect(
            $shipmentIds,
            $operationResult->getSuccessfullyOrPartlySuccessfullyProcessedShipmentIds(),
        ));
        $successfulShipmentBlueprintsByShipmentId = array_intersect_key(
            $shipmentBlueprintsByShipmentId,
            array_flip($successfulShipmentIds),
        );
        if ($successfulShipmentBlueprintsByShipmentId === []) {
            return;
        }

        $this->finalizeSuccessfulOutgoingShipments($successfulShipmentBlueprintsByShipmentId, $context);
        $this->shippingLabelCreatedFlowDispatcher->dispatchForShipments($successfulShipmentIds, $context);
    }

    /**
     * @param non-empty-array<string, ShipmentBlueprint> $shipmentBlueprintsByShipmentId
     */
    private function finalizeSuccessfulOutgoingShipments(array $shipmentBlueprintsByShipmentId, Context $context): void
    {
        $shipmentIds = array_keys($shipmentBlueprintsByShipmentId);
        $this->shipmentTrackingCodeUpdater->copyTrackingCodesOfShipmentsToOrders($shipmentIds, $context);

        $enclosedReturnLabelShipmentIds = array_keys(array_filter(
            $shipmentBlueprintsByShipmentId,
            fn(ShipmentBlueprint $shipmentBlueprint) => $this->hasEnclosedReturnLabel($shipmentBlueprint),
        ));
        if ($enclosedReturnLabelShipmentIds !== []) {
            $this->shipmentTrackingCodeUpdater->copyReturnTrackingCodesOfShipmentsToOrders(
                $enclosedReturnLabelShipmentIds,
                $context,
            );
            $this->eventDispatcher->dispatch(
                new ReturnShipmentsChangedEvent($enclosedReturnLabelShipmentIds, $context),
            );
        }
    }

    /**
     * @param list<string> $shipmentIds
     */
    private function finalizeIncomingShipments(
        array $shipmentIds,
        ShipmentsOperationResultSet $operationResult,
        Context $context,
    ): void {
        $fullyFailedShipmentIds = array_values(array_filter(
            $shipmentIds,
            fn(string $shipmentId) => $operationResult->getResultForShipment($shipmentId) === ShipmentsOperationResultSet::RESULT_NONE_SUCCESSFUL,
        ));
        if ($fullyFailedShipmentIds !== []) {
            $this->entityManager->delete(ShipmentDefinition::class, $fullyFailedShipmentIds, $context);
        }

        $successfulShipmentIds = array_values(array_intersect(
            $shipmentIds,
            $operationResult->getSuccessfullyOrPartlySuccessfullyProcessedShipmentIds(),
        ));
        if ($successfulShipmentIds === []) {
            return;
        }

        $this->finalizeSuccessfulIncomingShipments($successfulShipmentIds, $context);
    }

    /**
     * @param non-empty-list<string> $shipmentIds
     */
    private function finalizeSuccessfulIncomingShipments(array $shipmentIds, Context $context): void
    {
        $this->shipmentTrackingCodeUpdater->copyReturnTrackingCodesOfShipmentsToOrders($shipmentIds, $context);
        $this->eventDispatcher->dispatch(new ReturnShipmentsChangedEvent($shipmentIds, $context));
    }

    /**
     * @param list<string> $shipmentIds
     */
    private function createFailedCarrierRegistrationResult(
        array $shipmentIds,
        CarrierEntity $carrier,
        Throwable $exception,
    ): ShipmentsOperationResultSet {
        if ($exception instanceof JsonApiErrorSerializable) {
            $error = $exception->serializeToJsonApiError();
        } else {
            $error = new JsonApiError(['detail' => $exception->getMessage()]);
        }
        $operationResult = new ShipmentsOperationResultSet();
        $operationResult->addShipmentOperationResult(
            ShipmentsOperationResult::createFailedOperationResultFromSource(
                processesShipmentIds: $shipmentIds,
                description: ShipmentsOperationDescription::createLabelsOfShipments(),
                sourceLabel: $carrier->getName(),
                sourceTechnicalName: $carrier->getTechnicalName(),
                errors: [$error],
            ),
        );

        return $operationResult;
    }

    private function createFailedShipmentCreationResult(
        string $shipmentId,
        JsonApiErrorSerializable $exception,
    ): ShipmentCreationResult {
        $operationResult = new ShipmentsOperationResultSet();
        $operationResult->addShipmentOperationResult(
            ShipmentsOperationResult::createFailedOperationResult(
                processesShipmentIds: [$shipmentId],
                description: ShipmentsOperationDescription::createLabelsOfShipments(),
                errors: [$exception->serializeToJsonApiError()],
            ),
        );

        return new ShipmentCreationResult(
            shipmentId: $shipmentId,
            operationResult: $operationResult,
        );
    }

    /**
     * Fill the payload for the shipments with necessary information, so we can save it to the DB
     *
     * Payloads without `orders` (ad-hoc shipments) must provide a `salesChannelId`.
     *
     * @param list<array<string, mixed>> $shipmentPayloads
     * @return list<array<string, mixed>>
     */
    private function completeShipmentPayloads(
        array $shipmentPayloads,
        object $carrierAdapter,
        Context $context,
    ): array {
        $orderIds = [];
        foreach ($shipmentPayloads as $shipmentPayload) {
            foreach ($shipmentPayload['orders'] ?? [] as $order) {
                $orderIds[] = $order['id'];
            }
        }

        $orders = new OrderCollection();
        if ($orderIds !== []) {
            /** @var OrderCollection $orders */
            $orders = $this->entityManager->findBy(
                OrderDefinition::class,
                [
                    'id' => $orderIds,
                ],
                $context,
                [
                    'salesChannel',
                    'deliveries',
                ],
            );
        }

        foreach ($shipmentPayloads as &$shipmentPayload) {
            $shipmentPayload['id'] ??= Uuid::randomHex();
            unset($shipmentPayload['carrier']);
            $shipmentPayload['carrierTechnicalName'] = $shipmentPayload['shipmentBlueprint']->getCarrierTechnicalName();
            unset($shipmentPayload['salesChannel']);
            $shipmentPayload['salesChannelId'] ??= $orders->get($shipmentPayload['orders'][0]['id'])->getSalesChannelId();
            if ($carrierAdapter instanceof CashOnDeliveryCapability) {
                $shipmentPayload['cashOnDeliveryEnabled'] = $carrierAdapter->isCashOnDeliveryEnabledInShipmentConfig(
                    $shipmentPayload['shipmentBlueprint']->getShipmentConfig(),
                );
            }
        }

        return $shipmentPayloads;
    }

    /**
     * @param list<array<string, mixed>> $shipmentsPayloads
     */
    private function registerShipments(
        array $shipmentsPayloads,
        ShippingDirection $shippingDirection,
        Context $context,
        bool $convertCarrierExceptionsToFailedResult = false,
    ): ShipmentsOperationResultSet {
        $registration = $this->prepareShipmentRegistration(
            $shipmentsPayloads,
            $shippingDirection,
            $context,
        );

        $registrationMethodName = $shippingDirection === ShippingDirection::Incoming ? 'registerReturnShipments' : 'registerShipments';

        try {
            $result = $this->registerShipmentsWithCarrier(
                $registration,
                $shippingDirection,
                $context,
                $convertCarrierExceptionsToFailedResult,
            );
            $this->assertCarrierProcessedAllShipments(
                $registrationMethodName,
                $registration['carrierTechnicalName'],
                $registration['shipmentIds'],
                $result,
            );
        } catch (Throwable $exception) {
            $this->entityManager->delete(
                ShipmentDefinition::class,
                $registration['shipmentIds'],
                $context,
            );

            throw $exception;
        }

        if ($shippingDirection === ShippingDirection::Incoming) {
            $this->finalizeIncomingShipments($registration['shipmentIds'], $result, $context);
        } else {
            $this->dispatchTelemetryForShipmentsRejectedForTheReceiverAddress($result, $registration['carrierTechnicalName']);
        }

        return $result;
    }

    private function dispatchTelemetryForShipmentsRejectedForTheReceiverAddress(
        ShipmentsOperationResultSet $result,
        string $carrierTechnicalName,
    ): void {
        $rejectedShipmentIds = [];
        foreach ($result->getShipmentsOperationResults() as $operationResult) {
            if (in_array(ShipmentsOperationFailureReason::ReceiverAddressRejected, $operationResult->getFailureReasons(), true)) {
                array_push($rejectedShipmentIds, ...$operationResult->getProcessedShipmentIds());
            }
        }
        $numberOfRejectedShipments = count(array_unique($rejectedShipmentIds));
        if ($numberOfRejectedShipments === 0) {
            return;
        }

        $this->eventDispatcher->dispatch(ShippingLabelTelemetry::createForShipmentsRejectedForTheReceiverAddress(
            $numberOfRejectedShipments,
            $carrierTechnicalName,
        ));
    }

    /**
     * @param array{
     *     carrier: CarrierEntity,
     *     carrierConfig: mixed,
     *     carrierTechnicalName: string,
     *     shipmentIds: list<string>
     * } $registration
     */
    private function registerShipmentsWithCarrier(
        array $registration,
        ShippingDirection $shippingDirection,
        Context $context,
        bool $convertCarrierExceptionsToFailedResult,
    ): ShipmentsOperationResultSet {
        try {
            if ($shippingDirection === ShippingDirection::Incoming) {
                return $this->carrierAdapterRegistry
                    ->getReturnShipmentsCapability($registration['carrierTechnicalName'])
                    ->registerReturnShipments(
                        $registration['shipmentIds'],
                        $registration['carrierConfig'],
                        $context,
                    );
            }

            return $this->carrierAdapterRegistry
                ->getCarrierAdapterByTechnicalName($registration['carrierTechnicalName'])
                ->registerShipments(
                    $registration['shipmentIds'],
                    $registration['carrierConfig'],
                    $context,
                );
        } catch (Throwable $exception) {
            if (!$convertCarrierExceptionsToFailedResult) {
                throw $exception;
            }

            return $this->createFailedCarrierRegistrationResult(
                $registration['shipmentIds'],
                $registration['carrier'],
                $exception,
            );
        }
    }

    /**
     * @param list<array<string, mixed>> $shipmentsPayloads
     * @return array{
     *     carrier: CarrierEntity,
     *     carrierConfig: mixed,
     *     carrierTechnicalName: string,
     *     shipmentIds: list<string>
     * }
     */
    private function prepareShipmentRegistration(
        array $shipmentsPayloads,
        ShippingDirection $shippingDirection,
        Context $context,
    ): array {
        $carrierTechnicalNames = array_values(array_unique(array_map(
            fn(array $shipmentPayload) => $shipmentPayload['shipmentBlueprint']->getCarrierTechnicalName(),
            $shipmentsPayloads,
        )));
        if (count($carrierTechnicalNames) !== 1) {
            throw new LogicException('Multiple carriers are not supported at this point.');
        }
        $carrierTechnicalName = $carrierTechnicalNames[0];
        if ($carrierTechnicalName === null) {
            throw ShipmentException::carrierNotSelected();
        }

        /** @var CarrierEntity $carrier */
        $carrier = $this->entityManager->findByPrimaryKey(
            CarrierDefinition::class,
            $carrierTechnicalName,
            $context,
        );
        if (!$carrier->isActive()) {
            throw ShipmentException::carrierNotActivated($carrier);
        }
        $containsOrderLessShipments = count(array_filter(
            $shipmentsPayloads,
            fn(array $shipmentPayload) => ($shipmentPayload['orders'] ?? []) === [],
        )) > 0;
        if (
            $containsOrderLessShipments
            && !$this->carrierAdapterRegistry->getCarrierAdapterByTechnicalName($carrier->getTechnicalName()) instanceof SupportsOrderLessShipments
        ) {
            throw ShipmentException::carrierDoesNotSupportOrderLessShipments($carrier->getName());
        }

        if ($shippingDirection === ShippingDirection::Incoming) {
            $carrierAdapter = $this->carrierAdapterRegistry->getReturnShipmentsCapability(
                $carrier->getTechnicalName(),
            );
        } else {
            $carrierAdapter = $this->carrierAdapterRegistry->getCarrierAdapterByTechnicalName(
                $carrier->getTechnicalName(),
            );
        }
        $shipmentsPayloads = $this->completeShipmentPayloads(
            $shipmentsPayloads,
            $carrierAdapter,
            $context,
        );
        $shipmentIds = array_map(fn(array $shipmentPayload) => $shipmentPayload['id'], $shipmentsPayloads);
        $salesChannelIds = array_values(array_unique(array_map(
            fn(array $shipmentPayload) => $shipmentPayload['salesChannelId'],
            $shipmentsPayloads,
        )));
        if (count($salesChannelIds) !== 1) {
            throw new LogicException('Multiple sales channels are not supported at this point.');
        }
        $carrierConfig = $this->configService->getConfigForSalesChannel(
            $carrier->getConfigDomain(),
            $salesChannelIds[0],
        );
        foreach ($shipmentsPayloads as $shipmentPayload) {
            $this->shipmentBlueprintCustomsInformationCompleter->completeForCarrier(
                $shipmentPayload['shipmentBlueprint'],
                $carrierConfig,
                $salesChannelIds[0],
            );
        }
        $this->entityManager->create(ShipmentDefinition::class, $shipmentsPayloads, $context);

        return [
            'carrier' => $carrier,
            'carrierConfig' => $carrierConfig,
            'carrierTechnicalName' => $carrierTechnicalName,
            'shipmentIds' => $shipmentIds,
        ];
    }

    /**
     * @param list<string> $shipmentIds
     */
    private function assertCarrierProcessedAllShipments(
        string $methodName,
        string $carrierName,
        array $shipmentIds,
        ShipmentsOperationResultSet $result,
    ): void {
        if ($result->didProcessAllShipments($shipmentIds)) {
            return;
        }

        throw new LogicException(sprintf(
            'Implementation of method %s for carrier adapter "%s" did not process every passed ShipmentEntity. ' .
            'Please make sure that the method returns a ShipmentsOperationResultSet that in total includes every ' .
            'passed ShipmentEntity at least once.',
            $methodName,
            $carrierName,
        ));
    }

    /**
     * @param list<array{productId: string, quantity: int}>|null $productsInParcel
     */
    private function createItemSelectionForProductsInParcel(
        ?OrderEntity $order,
        ?array $productsInParcel,
    ): ShipmentBlueprintCreationRequestItemSelection {
        if ($productsInParcel === null) {
            return ShipmentBlueprintCreationRequestItemSelection::all();
        }

        if ($order === null) {
            return ShipmentBlueprintCreationRequestItemSelection::all();
        }

        $remainingQuantityByProductId = [];
        foreach ($productsInParcel as $productInParcel) {
            $remainingQuantityByProductId[$productInParcel['productId']] = (
                $remainingQuantityByProductId[$productInParcel['productId']] ?? 0
            ) + $productInParcel['quantity'];
        }

        $orderLineItems = $order->getLineItems() ?? throw new AssociationNotLoadedException('lineItems', $order);
        $orderLineItemQuantities = [];
        foreach ($orderLineItems as $orderLineItem) {
            if (!$this->isSupportedProductOrderLineItem($orderLineItem)) {
                continue;
            }

            $productId = $orderLineItem->getProductId();
            $quantity = $remainingQuantityByProductId[$productId] ?? 0;
            if ($quantity <= 0) {
                continue;
            }

            $orderLineItemQuantity = min($quantity, $orderLineItem->getQuantity());
            $orderLineItemQuantities[$orderLineItem->getId()] = $orderLineItemQuantity;
            $remainingQuantityByProductId[$productId] -= $orderLineItemQuantity;
        }

        if ($orderLineItemQuantities === []) {
            return ShipmentBlueprintCreationRequestItemSelection::none();
        }

        return ShipmentBlueprintCreationRequestItemSelection::byOrderLineItemQuantities($orderLineItemQuantities);
    }

    /**
     * @param list<string> $orderIds
     */
    private function loadOrdersForLegacyProductSelection(array $orderIds, Context $context): OrderCollection
    {
        if ($orderIds === []) {
            return new OrderCollection();
        }

        /** @var OrderCollection $orders */
        $orders = $this->entityManager->findBy(
            OrderDefinition::class,
            ['id' => $orderIds],
            $context,
            ['lineItems'],
        );

        return $orders;
    }

    private function isSupportedProductOrderLineItem(OrderLineItemEntity $orderLineItem): bool
    {
        return
            $orderLineItem->getQuantity() > 0
            && $orderLineItem->getType() === LineItem::PRODUCT_LINE_ITEM_TYPE
            && !in_array(State::IS_DOWNLOAD, $orderLineItem->getStates(), true);
    }
}
