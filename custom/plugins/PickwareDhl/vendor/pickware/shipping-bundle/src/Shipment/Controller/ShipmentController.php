<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Shipment\Controller;

use Pickware\ApiVersioningBundle\Attributes\ApiLayer;
use Pickware\DalBundle\EntityManager;
use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;
use Pickware\HttpUtils\ResponseFactory;
use Pickware\ShippingBundle\Carrier\CarrierAdapterException;
use Pickware\ShippingBundle\Config\ConfigException;
use Pickware\ShippingBundle\Notifications\NotificationService;
use Pickware\ShippingBundle\Shipment\ApiVersioning\ApiVersion20240426\ShipmentBlueprintApiLayer as ApiVersion20240426ShipmentBlueprintApiLayer;
use Pickware\ShippingBundle\Shipment\Blueprint\ShipmentBlueprintOverride;
use Pickware\ShippingBundle\Shipment\Model\ShipmentDefinition;
use Pickware\ShippingBundle\Shipment\Model\ShipmentEntity;
use Pickware\ShippingBundle\Shipment\ShipmentBlueprint;
use Pickware\ShippingBundle\Shipment\ShipmentBlueprintCreationConfiguration;
use Pickware\ShippingBundle\Shipment\ShipmentBlueprintCreationItem;
use Pickware\ShippingBundle\Shipment\ShipmentException;
use Pickware\ShippingBundle\Shipment\ShipmentService;
use Pickware\ValidationBundle\Annotation\JsonParameterAsUuid;
use Pickware\ValidationBundle\Annotation\JsonValidation;
use Shopware\Core\Framework\Context;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Annotation\Route;

#[AsController]
#[Route(defaults: ['_routeScope' => ['api']])]
class ShipmentController
{
    public function __construct(
        private readonly ShipmentService $shipmentService,
        private readonly NotificationService $notificationService,
        private readonly EntityManager $entityManager,
    ) {}

    #[ApiLayer(ids: [ApiVersion20240426ShipmentBlueprintApiLayer::class])]
    #[JsonValidation(schemaFilePath: 'create-shipment-blueprint-for-order-payload.schema.json')]
    #[Route(
        path: '/api/_action/pickware-shipping/shipment/create-shipment-blueprint-for-order',
        name: 'api.action.pickware-shipping.shipment.create-shipment-blueprint-for-order',
        methods: ['POST'],
    )]
    public function createShipmentBlueprintForOrder(Request $request, Context $context): Response
    {
        $requestPayload = $request->request->all();
        $orderId = $requestPayload['orderId'];
        $productsInParcel = $requestPayload['productsInParcel'] ?? null;
        $shipmentBlueprintCreationConfiguration = ShipmentBlueprintCreationConfiguration::fromArray(
            $requestPayload['configuration'] ?? [],
        );

        $notifications = $this->notificationService->collectNotificationsInCallback(
            function() use (
                $context,
                $orderId,
                $productsInParcel,
                $shipmentBlueprintCreationConfiguration,
                &$result,
            ): void {
                $result = $this->shipmentService->createShipmentBlueprintForOrder(
                    orderId: $orderId,
                    shipmentBlueprintCreationConfiguration: $shipmentBlueprintCreationConfiguration,
                    productsInParcel: $productsInParcel,
                    context: $context,
                );
            },
        );

        return new JsonResponse([
            'shipmentBlueprint' => $result->shipmentBlueprint,
            'notifications' => $notifications,
            'removedFields' => $result->removedFields,
        ]);
    }

    #[JsonValidation(schemaFilePath: 'create-shipment-blueprints-for-orders-payload.schema.json')]
    #[Route(
        path: '/api/_action/pickware-shipping/shipment/create-shipment-blueprints-for-orders',
        name: 'api.action.pickware-shipping.shipment.create-shipment-blueprints-for-orders',
        methods: ['POST'],
    )]
    public function createShipmentBlueprintsForOrders(Request $request, Context $context): Response
    {
        $shipmentBlueprintOverride = null;
        if ($request->request->has('shipmentBlueprintOverride')) {
            /** @var array{carrierTechnicalName: string, shipmentConfig?: array<string, mixed>} $shipmentBlueprintOverridePayload */
            $shipmentBlueprintOverridePayload = $request->request->all('shipmentBlueprintOverride');
            $shipmentBlueprintOverride = ShipmentBlueprintOverride::fromArray($shipmentBlueprintOverridePayload);
        }
        $shipmentBlueprintCreationItems = [];
        foreach ($request->request->all()['orderIds'] ?? [] as $orderId) {
            $shipmentBlueprintCreationItems[] = new ShipmentBlueprintCreationItem(
                orderId: $orderId,
                configuration: ShipmentBlueprintCreationConfiguration::makeDefault(),
                shipmentBlueprintOverride: $shipmentBlueprintOverride,
            );
        }

        $notifications = $this->notificationService->collectNotificationsInCallback(
            function() use ($context, $shipmentBlueprintCreationItems, &$result): void {
                $result = $this->shipmentService->createShipmentBlueprintsForOrders(
                    $shipmentBlueprintCreationItems,
                    $context,
                );
            },
        );

        return new JsonResponse([
            'shipmentBlueprintsWithOrderId' => $result,
            'notifications' => $notifications,
        ]);
    }

    #[JsonValidation(schemaFilePath: 'create-shipment-for-order-payload.schema.json')]
    #[Route(
        path: '/api/_action/pickware-shipping/shipment/create-shipment-for-order',
        name: 'api.action.pickware-shipping.shipment.create-shipment-for-order',
        methods: ['POST'],
    )]
    public function createShipmentForOrder(
        Request $request,
        #[JsonParameterAsUuid] string $orderId,
        Context $context,
    ): Response {
        try {
            $result = $this->shipmentService->createShipmentForOrder(
                ShipmentBlueprint::fromArray($request->request->all()['shipmentBlueprint']),
                $orderId,
                $context,
            );
        } catch (ConfigException | CarrierAdapterException | ShipmentException $exception) {
            return $exception
                ->serializeToJsonApiError()
                ->setStatus(Response::HTTP_BAD_REQUEST)
                ->toJsonApiErrorResponse();
        }

        return new JsonResponse($result);
    }

    #[JsonValidation(schemaFilePath: 'create-shipments-for-orders-payload.schema.json')]
    #[Route(
        path: '/api/_action/pickware-shipping/shipment/create-shipments-for-orders',
        name: 'api.action.pickware-shipping.shipment.create-shipments-for-orders',
        methods: ['POST'],
    )]
    public function createShipmentsForOrders(Request $request, Context $context): Response
    {
        $shipmentBlueprintsWithOrderIdArrays = $request->request->all()['shipmentBlueprintsWithOrderId'];

        try {
            $shipmentPayloads = [];
            foreach ($shipmentBlueprintsWithOrderIdArrays as $shipmentBlueprintWithOrderArray) {
                $shipmentPayloads[] = [
                    'orders' => [
                        ['id' => $shipmentBlueprintWithOrderArray['orderId']],
                    ],
                    'shipmentBlueprint' => ShipmentBlueprint::fromArray($shipmentBlueprintWithOrderArray['shipmentBlueprint']),
                ];
            }
            $result = $this->shipmentService->createShipmentsForOrders($shipmentPayloads, $context);
        } catch (ConfigException | CarrierAdapterException | ShipmentException $exception) {
            return $exception
                ->serializeToJsonApiError()
                ->setStatus(Response::HTTP_BAD_REQUEST)
                ->toJsonApiErrorResponse();
        }

        return new JsonResponse($result);
    }

    /**
     * @deprecated tag:next-major The route pickware-shipping-shipment/{shipmentId}/aggregated-tracking-urls is deprecated and will be removed. Use _action/pickware-shipping/shipment/{shipmentId}/aggregated-tracking-urls instead.
     */
    #[Route(
        path: '/api/_action/pickware-shipping/shipment/{shipmentId}/aggregated-tracking-urls',
        name: 'api.action.pickware-shipping.shipment.aggregated-tracking-urls',
        requirements: ['shipmentId' => '[a-fA-F0-9]{32}'],
        methods: ['GET'],
    )]
    #[Route(
        path: '/api/pickware-shipping-shipment/{shipmentId}/aggregated-tracking-urls',
        name: 'api.pickware_shipping_shipment.aggregated-tracking-urls',
        requirements: ['shipmentId' => '[a-fA-F0-9]{32}'],
        methods: ['GET'],
    )]
    public function shipmentAggregatedTrackingUrls(string $shipmentId, Context $context): JsonResponse
    {
        $urls = $this->shipmentService->getTrackingUrlsForShipment($shipmentId, $context);

        return new JsonResponse($urls);
    }

    #[Route(
        path: '/api/_action/pickware-shipping/shipment/cancel-shipment',
        name: 'api.action.pickware-shipping-shipment.cancel',
        methods: ['POST'],
    )]
    public function cancelShipment(Context $context, #[JsonParameterAsUuid] ?string $shipmentId = null): JsonResponse
    {
        // The Uuid constraint lets an empty string pass.
        if (!$shipmentId) {
            return ResponseFactory::createParameterMissingResponse('shipmentId');
        }

        /** @var ShipmentEntity $shipment */
        $shipment = $this->entityManager->findByPrimaryKey(ShipmentDefinition::class, $shipmentId, $context, [
            'carrier',
            'salesChannel',
        ]);

        if ($shipment === null) {
            return (new LocalizableJsonApiError([
                'status' => Response::HTTP_BAD_REQUEST,
                'title' => [
                    'de' => 'Sendung nicht gefunden',
                    'en' => 'Shipment not found',
                ],
                'detail' => [
                    'de' => 'Die Sendung wurde nicht gefunden. Lade die Seite neu.',
                    'en' => 'The shipment was not found. Reload the page.',
                ],
            ]))->toJsonApiErrorResponse();
        }

        $result = $this->shipmentService->cancelShipment($shipmentId, $context);

        return new JsonResponse($result);
    }

    #[JsonValidation(schemaFilePath: 'create-shipment-blueprint-for-order-payload.schema.json')]
    #[Route(
        path: '/api/_action/pickware-shipping/shipment/create-return-shipment-blueprint-for-order',
        name: 'api.action.pickware-shipping.shipment.create-return-shipment-blueprint-for-order',
        methods: ['POST'],
    )]
    public function createReturnShipmentBlueprintForOrder(Request $request, Context $context): Response
    {
        $orderId = $request->request->getAlnum('orderId');
        $shipmentBlueprintCreationConfigurationParameter = $request->request->all('configuration');
        $shipmentBlueprintCreationConfiguration = ShipmentBlueprintCreationConfiguration::fromArray(
            $shipmentBlueprintCreationConfigurationParameter,
        );

        $notifications = $this->notificationService->collectNotificationsInCallback(
            function() use ($context, $orderId, $shipmentBlueprintCreationConfiguration, &$result): void {
                $result = $this->shipmentService->createReturnShipmentBlueprintForOrder(
                    $orderId,
                    $shipmentBlueprintCreationConfiguration,
                    $context,
                );
            },
        );

        return new JsonResponse([
            'shipmentBlueprint' => $result->shipmentBlueprint,
            'notifications' => $notifications,
            'removedFields' => $result->removedFields,
        ]);
    }

    #[JsonValidation(schemaFilePath: 'create-shipment-for-order-payload.schema.json')]
    #[Route(
        path: '/api/_action/pickware-shipping/shipment/create-return-shipment-for-order',
        name: 'api.action.pickware-shipping.shipment.create-return-shipment-for-order',
        methods: ['POST'],
    )]
    public function createReturnShipmentForOrder(
        Request $request,
        #[JsonParameterAsUuid] string $orderId,
        Context $context,
    ): Response {
        try {
            $result = $this->shipmentService->createReturnShipmentForOrder(
                ShipmentBlueprint::fromArray($request->request->all()['shipmentBlueprint']),
                $orderId,
                $context,
            );
        } catch (ConfigException | CarrierAdapterException | ShipmentException $exception) {
            return $exception
                ->serializeToJsonApiError()
                ->setStatus(Response::HTTP_BAD_REQUEST)
                ->toJsonApiErrorResponse();
        }

        return new JsonResponse($result);
    }
}
