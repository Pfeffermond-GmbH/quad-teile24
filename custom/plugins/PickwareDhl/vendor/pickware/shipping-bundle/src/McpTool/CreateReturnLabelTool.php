<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\McpTool;

use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;
use Pickware\AiBundle\Mcp\ShopwareContextResolver;
use Pickware\AiBundle\Mcp\Tool\AclPrivilegeRequiringMcpTool;
use Pickware\HttpUtils\JsonApi\JsonApiError;
use Pickware\HttpUtils\JsonApi\JsonApiErrorSerializable;
use Pickware\ShippingBundle\Carrier\CarrierAdapterException;
use Pickware\ShippingBundle\Config\ConfigException;
use Pickware\ShippingBundle\Shipment\ShipmentBlueprintCreationConfiguration;
use Pickware\ShippingBundle\Shipment\ShipmentException;
use Pickware\ShippingBundle\Shipment\ShipmentService;
use Pickware\ShippingBundle\Shipment\ShipmentsOperationResultSet;
use Shopware\Core\Framework\Context;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Throwable;

#[AutoconfigureTag('mcp.tool')]
#[McpTool(
    name: 'create_return_label',
    title: 'Create return label',
    description: 'Creates a return shipping label for an order and returns the return shipment IDs. An order can have several active return shipments, so every call creates another label. Check the order\'s existing return shipments first if you only need a label when none is available yet.',
    annotations: new ToolAnnotations(
        readOnlyHint: false,
        destructiveHint: false,
        idempotentHint: false,
        openWorldHint: true,
    ),
)]
class CreateReturnLabelTool implements AclPrivilegeRequiringMcpTool
{
    public function __construct(
        private readonly ShipmentService $shipmentService,
        private readonly ShopwareContextResolver $contextResolver,
        private readonly ActiveReturnShipmentLookup $activeReturnShipmentLookup,
    ) {}

    /** @return array<string, mixed> */
    public function __invoke(
        #[Schema(description: 'The ID of the order for which to create a return label.', minLength: 1)]
        string $orderId,
    ): array {
        try {
            $context = $this->contextResolver->getContext();
            $this->activeReturnShipmentLookup->assertOrderExists($orderId, $context);

            return $this->createReturnLabel($orderId, $context);
        } catch (ToolCallException $e) {
            throw $e;
        } catch (ConfigException | CarrierAdapterException | ShipmentException $e) {
            throw new ToolCallException($this->formatJsonApiErrorSerializableException($e), 0, $e);
        } catch (Throwable $e) {
            throw new ToolCallException('Unable to create the return label.', 0, $e);
        }
    }

    /** @return array<string, mixed> */
    private function createReturnLabel(string $orderId, Context $context): array
    {
        $blueprintResult = $this->shipmentService->createReturnShipmentBlueprintForOrder(
            $orderId,
            ShipmentBlueprintCreationConfiguration::makeDefault(),
            $context,
        );
        $operationResultSet = $this->shipmentService->createReturnShipmentForOrder(
            $blueprintResult->shipmentBlueprint,
            $orderId,
            $context,
        );

        $shipmentIds = $operationResultSet->getSuccessfullyOrPartlySuccessfullyProcessedShipmentIds();
        if ($shipmentIds === []) {
            throw new ToolCallException(sprintf(
                'Unable to create a return label for order %s. %s',
                $orderId,
                $this->formatOperationResultErrors($operationResultSet),
            ));
        }

        return [
            'shipmentIds' => $shipmentIds,
            'operationResult' => $operationResultSet,
        ];
    }

    private function formatJsonApiErrorSerializableException(JsonApiErrorSerializable&Throwable $exception): string
    {
        return $exception->serializeToJsonApiError()->getDetail() ?? $exception->getMessage();
    }

    private function formatOperationResultErrors(ShipmentsOperationResultSet $operationResultSet): string
    {
        $messages = [];
        foreach ($operationResultSet->getShipmentsOperationResults() as $operationResult) {
            $errorTexts = array_values(array_filter(array_map(
                fn(JsonApiError $error): ?string => array_values(array_filter([$error->getDetail(), $error->getTitle()]))[0] ?? null,
                $operationResult->getErrors() ?? [],
            )));
            array_push($messages, ...($errorTexts === [] ? [$operationResult->getDescription()] : $errorTexts));
        }
        $messages = array_filter($messages);

        return $messages === [] ? 'The carrier did not return a successful shipment result.' : implode(' ', $messages);
    }

    /**
     * @return list<string>
     */
    public function getRequiredAclPrivileges(): array
    {
        return [
            'order:read',
            'pickware_shipping_shipment:read',
            // The shipment blueprint picks the order's shipping method and the shipment is registered with the carrier
            // configured for it.
            'pickware_shipping_carrier:read',
            'shipping_method:read',
            'pickware_document:create',
            'pickware_shipping_document_shipment_mapping:create',
            'pickware_shipping_document_tracking_code_mapping:create',
            'pickware_shipping_shipment:create',
            'pickware_shipping_shipment:delete',
            'pickware_shipping_shipment:update',
            'pickware_shipping_shipment_order_mapping:create',
            'pickware_shipping_tracking_code:create',
            // ShipmentTrackingCodeUpdater still copies the return tracking codes onto the order in the system scope,
            // but that BC fallback is deprecated for the next major, after which this write needs the privilege.
            'order:update',
        ];
    }
}
