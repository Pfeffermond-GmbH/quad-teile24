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

use Pickware\ShippingBundle\Carrier\CarrierAdapterException;
use Pickware\ShippingBundle\Config\ConfigException;
use Pickware\ShippingBundle\Config\SalesChannelSpecificShippingConfigurationFinder;
use Pickware\ShippingBundle\Mail\LabelMailerService;
use Pickware\ShippingBundle\Mail\LabelMailerValidationException;
use Pickware\ShippingBundle\Notifications\NotificationService;
use Pickware\ShippingBundle\Shipment\Address;
use Pickware\ShippingBundle\Shipment\Blueprint\LocationMerchantAddressResolver;
use Pickware\ShippingBundle\Shipment\Blueprint\ShipmentBlueprintCreationRequest;
use Pickware\ShippingBundle\Shipment\Blueprint\ShipmentBlueprintCreationRequestItemSelection;
use Pickware\ShippingBundle\Shipment\Blueprint\ShipmentBlueprintCreationService;
use Pickware\ShippingBundle\Shipment\Model\ShippingDirection;
use Pickware\ShippingBundle\Shipment\ShipmentBlueprint;
use Pickware\ShippingBundle\Shipment\ShipmentCreationRequest;
use Pickware\ShippingBundle\Shipment\ShipmentException;
use Pickware\ShippingBundle\Shipment\ShipmentOrderAssignmentValidationException;
use Pickware\ShippingBundle\Shipment\ShipmentService;
use Pickware\ValidationBundle\Annotation\JsonValidation;
use Shopware\Core\Framework\Context;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Annotation\Route;

#[AsController]
#[Route(defaults: ['_routeScope' => ['api']])]
class AdHocShipmentController
{
    public function __construct(
        private readonly ShipmentService $shipmentService,
        private readonly ShipmentBlueprintCreationService $shipmentBlueprintCreationService,
        private readonly SalesChannelSpecificShippingConfigurationFinder $salesChannelSpecificShippingConfigurationFinder,
        private readonly NotificationService $notificationService,
        private readonly LabelMailerService $labelMailerService,
        private readonly ?LocationMerchantAddressResolver $locationMerchantAddressResolver = null,
    ) {}

    #[Route(
        path: '/api/_action/pickware-shipping/shipment/ad-hoc-shipment-sales-channel-configuration',
        name: 'api.action.pickware-shipping.shipment.ad-hoc-shipment-sales-channel-configuration',
        methods: ['GET'],
    )]
    public function getAdHocShipmentSalesChannelConfiguration(Context $context): Response
    {
        return new JsonResponse([
            'salesChannelIdsWithSpecificShippingConfiguration' => $this->salesChannelSpecificShippingConfigurationFinder
                ->findSalesChannelIdsWithSpecificShippingConfiguration($context),
        ]);
    }

    #[JsonValidation(schemaFilePath: 'create-ad-hoc-shipment-blueprint-payload.schema.json')]
    #[Route(
        path: '/api/_action/pickware-shipping/shipment/create-ad-hoc-shipment-blueprint',
        name: 'api.action.pickware-shipping.shipment.create-ad-hoc-shipment-blueprint',
        methods: ['POST'],
    )]
    public function createAdHocShipmentBlueprint(Request $request, Context $context): Response
    {
        $payload = $request->request->all();
        $senderAddress = $payload['senderAddress'] ?? null;
        $receiverAddress = $payload['receiverAddress'] ?? null;

        $shippingDirection = ShippingDirection::from($payload['shippingDirection']);

        try {
            $blueprintCreationRequest = new ShipmentBlueprintCreationRequest(
                orderId: null,
                shippingDirection: $shippingDirection,
                itemSelection: $this->createItemSelection($payload['products'] ?? []),
                shippingMethodId: $payload['shippingMethodId'] ?? null,
                senderAddress: $senderAddress === null ? null : Address::fromArray($senderAddress),
                receiverAddress: $receiverAddress === null ? null : Address::fromArray($receiverAddress),
                locationMerchantAddress: $this->resolveMerchantAddressOfLocation(
                    $payload['merchantLocationId'] ?? null,
                    $shippingDirection,
                    $payload['salesChannelId'],
                    $context,
                ),
                skipParcelRepacking: $payload['skipParcelRepacking'] ?? false,
                salesChannelId: $payload['salesChannelId'],
                customerAddressId: $payload['customerAddressId'] ?? null,
            );
            $notifications = $this->notificationService->collectNotificationsInCallback(
                function() use ($blueprintCreationRequest, $context, &$result): void {
                    $result = $this->shipmentBlueprintCreationService->createShipmentBlueprint(
                        $blueprintCreationRequest,
                        $context,
                    );
                },
            );
        } catch (ConfigException | CarrierAdapterException | ShipmentException $exception) {
            return $exception
                ->serializeToJsonApiError()
                ->setStatus(Response::HTTP_BAD_REQUEST)
                ->toJsonApiErrorResponse();
        }

        return new JsonResponse([
            'shipmentBlueprint' => $result->shipmentBlueprint,
            'notifications' => $notifications,
        ]);
    }

    #[JsonValidation(schemaFilePath: 'create-ad-hoc-shipment-payload.schema.json')]
    #[Route(
        path: '/api/_action/pickware-shipping/shipment/create-ad-hoc-shipment',
        name: 'api.action.pickware-shipping.shipment.create-ad-hoc-shipment',
        methods: ['POST'],
    )]
    public function createAdHocShipment(Request $request, Context $context): Response
    {
        $shipmentCreationRequest = new ShipmentCreationRequest(
            orderId: null,
            shipmentBlueprint: ShipmentBlueprint::fromArray($request->request->all()['shipmentBlueprint']),
            shippingDirection: ShippingDirection::from($request->request->getString('shippingDirection')),
            salesChannelId: $request->request->getString('salesChannelId'),
        );

        try {
            $result = $this->shipmentService->createShipment($shipmentCreationRequest, $context);
        } catch (ConfigException | CarrierAdapterException | ShipmentException $exception) {
            return $exception
                ->serializeToJsonApiError()
                ->setStatus(Response::HTTP_BAD_REQUEST)
                ->toJsonApiErrorResponse();
        }

        return new JsonResponse($result->operationResult);
    }

    #[JsonValidation(schemaFilePath: 'send-return-labels-of-ad-hoc-shipment-to-customer-payload.schema.json')]
    #[Route(
        path: '/api/_action/pickware-shipping/shipment/send-return-labels-of-ad-hoc-shipment-to-customer',
        name: 'api.action.pickware-shipping.shipment.send-return-labels-of-ad-hoc-shipment-to-customer',
        methods: ['POST'],
    )]
    public function sendReturnLabelsOfAdHocShipmentToCustomer(Request $request, Context $context): Response
    {
        try {
            $this->labelMailerService->sendReturnLabelsOfShipmentWithoutOrderToCustomer(
                $request->request->getString('shipmentId'),
                $context,
            );
        } catch (LabelMailerValidationException $exception) {
            return $exception->serializeToJsonApiError()->toJsonApiErrorResponse(Response::HTTP_BAD_REQUEST);
        }

        return new Response('', Response::HTTP_NO_CONTENT);
    }

    #[JsonValidation(schemaFilePath: 'assign-ad-hoc-shipment-to-order-payload.schema.json')]
    #[Route(
        path: '/api/_action/pickware-shipping/shipment/assign-ad-hoc-shipment-to-order',
        name: 'api.action.pickware-shipping.shipment.assign-ad-hoc-shipment-to-order',
        methods: ['POST'],
    )]
    public function assignAdHocShipmentToOrder(Request $request, Context $context): Response
    {
        try {
            $this->shipmentService->assignShipmentToOrder(
                $request->request->getString('shipmentId'),
                $request->request->getString('orderId'),
                $context,
            );
        } catch (ShipmentOrderAssignmentValidationException $exception) {
            return $exception->serializeToJsonApiError()->toJsonApiErrorResponse(Response::HTTP_BAD_REQUEST);
        }

        return new Response('', Response::HTTP_NO_CONTENT);
    }

    private function resolveMerchantAddressOfLocation(
        ?string $locationId,
        ShippingDirection $shippingDirection,
        string $salesChannelId,
        Context $context,
    ): ?Address {
        if ($locationId === null) {
            if ($shippingDirection !== ShippingDirection::Incoming) {
                return null;
            }

            return $this->locationMerchantAddressResolver?->resolveMerchantAddressOfDefaultReturnLocation(
                $salesChannelId,
                $context,
            );
        }

        if ($this->locationMerchantAddressResolver === null) {
            throw ShipmentException::merchantLocationsNotAvailable();
        }

        return $this->locationMerchantAddressResolver->resolveMerchantAddressOfLocation(
            $locationId,
            $salesChannelId,
            $context,
        ) ?? throw ShipmentException::merchantLocationNotFound($locationId);
    }

    /**
     * @param list<array{productId: string, quantity: int}> $products
     */
    private function createItemSelection(array $products): ShipmentBlueprintCreationRequestItemSelection
    {
        if ($products === []) {
            return ShipmentBlueprintCreationRequestItemSelection::none();
        }

        $productQuantities = [];
        foreach ($products as $product) {
            $productQuantities[$product['productId']] = ($productQuantities[$product['productId']] ?? 0) + $product['quantity'];
        }

        return ShipmentBlueprintCreationRequestItemSelection::byProductQuantities($productQuantities);
    }
}
