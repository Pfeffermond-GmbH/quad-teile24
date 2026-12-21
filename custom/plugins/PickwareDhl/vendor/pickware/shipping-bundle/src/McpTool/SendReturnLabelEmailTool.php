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
use Pickware\ShippingBundle\Mail\LabelMailerException;
use Pickware\ShippingBundle\Mail\LabelMailerService;
use Shopware\Core\Framework\Context;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Throwable;

#[AutoconfigureTag('mcp.tool')]
#[McpTool(
    name: 'send_return_label_email',
    title: 'Send return label email',
    description: 'Sends an existing return label shipment to the order customer by email. Pass shipmentId when the order has multiple active return shipments; otherwise the single active return shipment for the order is used.',
    annotations: new ToolAnnotations(
        readOnlyHint: false,
        destructiveHint: false,
        idempotentHint: false,
        openWorldHint: true,
    ),
)]
class SendReturnLabelEmailTool implements AclPrivilegeRequiringMcpTool
{
    public function __construct(
        private readonly LabelMailerService $labelMailerService,
        private readonly ShopwareContextResolver $contextResolver,
        private readonly ActiveReturnShipmentLookup $activeReturnShipmentLookup,
    ) {}

    /** @return array<string, mixed> */
    public function __invoke(
        #[Schema(description: 'The ID of the order whose customer should receive the return label email.', minLength: 1)]
        string $orderId,
        #[Schema(description: 'The ID of the return shipment whose labels should be sent. Omit this when the order has exactly one active return shipment.', minLength: 1)]
        ?string $shipmentId = null,
    ): array {
        try {
            $context = $this->contextResolver->getContext();
            $this->activeReturnShipmentLookup->assertOrderExists($orderId, $context);
            $shipmentId = $this->resolveShipmentId($orderId, $shipmentId, $context);

            $this->labelMailerService->sendReturnLabelsOfShipmentToOrderCustomer($shipmentId, $orderId, $context);

            return [
                'sent' => true,
                'orderId' => $orderId,
                'shipmentId' => $shipmentId,
            ];
        } catch (ToolCallException $e) {
            throw $e;
        } catch (LabelMailerException $e) {
            throw new ToolCallException($e->serializeToJsonApiError()->getDetail() ?? $e->getMessage(), 0, $e);
        } catch (Throwable $e) {
            throw new ToolCallException('Unable to send the return label email.', 0, $e);
        }
    }

    private function resolveShipmentId(string $orderId, ?string $shipmentId, Context $context): string
    {
        $activeReturnShipmentIds = $this->activeReturnShipmentLookup->getActiveReturnShipmentIds(
            $orderId,
            $context,
            $shipmentId,
        );

        if ($shipmentId !== null) {
            if ($activeReturnShipmentIds === []) {
                throw new ToolCallException(sprintf(
                    'Active return shipment with ID %s for order %s not found.',
                    $shipmentId,
                    $orderId,
                ));
            }

            return $shipmentId;
        }

        return match (count($activeReturnShipmentIds)) {
            0 => throw new ToolCallException(sprintf('No active return shipment found for order %s.', $orderId)),
            1 => $activeReturnShipmentIds[0],
            default => throw new ToolCallException(sprintf(
                'Multiple active return shipments found for order %s. Pass shipmentId to choose one.',
                $orderId,
            )),
        };
    }

    /**
     * @return list<string>
     */
    public function getRequiredAclPrivileges(): array
    {
        return [
            // The mail is rendered from the carrier's return label mail template and addressed to the order customer,
            // and it attaches the label documents of the return shipment. Sending it writes no entity.
            'order:read',
            'mail_template:read',
            'pickware_document:read',
            'pickware_shipping_shipment:read',
        ];
    }
}
