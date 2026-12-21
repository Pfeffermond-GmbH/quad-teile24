<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\Tool;

use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;
use Pickware\AiBundle\Mcp\ShopwareContextResolver;
use Pickware\DalBundle\EntityManager;
use Pickware\DalBundle\EntityManagerException;
use Pickware\HttpUtils\JsonApi\JsonApiErrorSerializable;
use Shopware\Core\Checkout\Cart\Order\RecalculationService;
use Shopware\Core\Checkout\Order\Aggregate\OrderLineItem\OrderLineItemDefinition;
use Shopware\Core\Checkout\Order\Aggregate\OrderLineItem\OrderLineItemEntity;
use Shopware\Core\Checkout\Order\OrderDefinition;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\ShopwareHttpException;

#[McpTool(
    name: 'delete_order_line_item',
    title: 'Delete order line item',
    description: 'Deletes a line item from an order and automatically recalculates totals.',
    annotations: new ToolAnnotations(
        title: 'Delete order line item',
        readOnlyHint: false,
        destructiveHint: true,
        idempotentHint: false,
        openWorldHint: false,
    ),
)]
class DeleteOrderLineItemTool implements AclPrivilegeRequiringMcpTool
{
    public function __construct(
        private readonly RecalculationService $recalculationService,
        private readonly EntityManager $entityManager,
        private readonly ShopwareContextResolver $contextResolver,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(
        #[Schema(description: 'The ID of the line item to delete.')]
        string $lineItemId,
    ): array {
        try {
            $context = $this->contextResolver->getContext();

            try {
                /** @var OrderLineItemEntity $lineItem */
                $lineItem = $this->entityManager->getByPrimaryKey(OrderLineItemDefinition::class, $lineItemId, $context);
            } catch (EntityManagerException $e) {
                throw new ToolCallException(sprintf('Order line item with ID %s not found.', $lineItemId), 0, $e);
            }

            $orderId = $lineItem->getOrderId();

            try {
                $this->entityManager->getByPrimaryKey(OrderDefinition::class, $orderId, $context);
            } catch (EntityManagerException $e) {
                throw new ToolCallException(sprintf('Order with ID %s not found.', $orderId), 0, $e);
            }

            $this->entityManager->runInTransactionWithRetry(function() use (
                $context,
                $lineItemId,
                $orderId,
            ): void {
                $versionId = $this->entityManager->createVersion(OrderDefinition::class, $orderId, $context);
                $versionContext = $context->createWithVersionId($versionId);

                $this->entityManager->delete(OrderLineItemDefinition::class, [$lineItemId], $versionContext);
                $this->recalculationService->recalculate($orderId, $versionContext);

                // Use system scope for merge to allow writing state-machine-state fields
                $context->scope(Context::SYSTEM_SCOPE, function(Context $context) use ($versionId): void {
                    $this->entityManager->merge(OrderDefinition::class, $versionId, $context);
                });
            });

            return ['success' => true];
        } catch (JsonApiErrorSerializable | ShopwareHttpException $e) {
            throw new ToolCallException(sprintf('Deleting the order line item failed: %s', $e->getMessage()), 0, $e);
        }
    }

    /**
     * @return list<string>
     */
    public function getRequiredAclPrivileges(): array
    {
        return [
            'order:read',
            'order_line_item:read',
            'order_line_item:delete',
        ];
    }
}
