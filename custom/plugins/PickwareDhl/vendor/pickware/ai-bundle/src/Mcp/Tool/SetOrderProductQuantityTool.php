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
use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Checkout\Cart\Order\RecalculationService;
use Shopware\Core\Checkout\Order\Aggregate\OrderLineItem\OrderLineItemDefinition;
use Shopware\Core\Checkout\Order\Aggregate\OrderLineItem\OrderLineItemEntity;
use Shopware\Core\Checkout\Order\OrderDefinition;
use Shopware\Core\Content\Product\ProductDefinition;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\ShopwareHttpException;

#[McpTool(
    name: 'set_order_product_quantity',
    title: 'Set a product quantity in an order',
    description: 'Sets the final quantity of a product in an existing order. If the product is not part of the order yet, it is added with the requested quantity; only an active product that is visible in the sales channel of the order can be added, and of a product with variants only one of its variants. The order totals are recalculated automatically.',
    annotations: new ToolAnnotations(
        title: 'Set a product quantity in an order',
        readOnlyHint: false,
        destructiveHint: false,
        idempotentHint: true,
        openWorldHint: false,
    ),
)]
class SetOrderProductQuantityTool implements AclPrivilegeRequiringMcpTool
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
        #[Schema(description: 'The ID of the order whose product quantity should be set.')]
        string $orderId,
        #[Schema(description: 'The ID of the product whose quantity should be set in the order.')]
        string $productId,
        #[Schema(description: 'The final quantity the product should have in the order after this tool call.', minimum: 1)]
        int $quantity,
    ): array {
        try {
            if ($quantity < 1) {
                throw new ToolCallException('Quantity must be at least 1.');
            }

            $context = $this->contextResolver->getContext();

            try {
                $this->entityManager->getByPrimaryKey(OrderDefinition::class, $orderId, $context);
            } catch (EntityManagerException $e) {
                throw new ToolCallException(sprintf('Order with ID %s not found.', $orderId), 0, $e);
            }

            try {
                $this->entityManager->getByPrimaryKey(ProductDefinition::class, $productId, $context);
            } catch (EntityManagerException $e) {
                throw new ToolCallException(sprintf('Product with ID %s not found.', $productId), 0, $e);
            }

            $this->entityManager->runInTransactionWithRetry(function() use (
                $context,
                $orderId,
                $productId,
                $quantity,
            ): void {
                $versionId = $this->entityManager->createVersion(OrderDefinition::class, $orderId, $context);
                $versionContext = $context->createWithVersionId($versionId);

                /** @var OrderLineItemEntity|null $existingLineItem */
                $existingLineItem = $this->entityManager->findOneBy(
                    OrderLineItemDefinition::class,
                    [
                        'orderId' => $orderId,
                        'productId' => $productId,
                        'type' => LineItem::PRODUCT_LINE_ITEM_TYPE,
                    ],
                    $versionContext,
                );

                if ($existingLineItem !== null) {
                    $this->entityManager->update(OrderLineItemDefinition::class, [
                        [
                            'id' => $existingLineItem->getId(),
                            'quantity' => $quantity,
                        ],
                    ], $versionContext);
                    $this->recalculationService->recalculate($orderId, $versionContext);
                } else {
                    try {
                        $this->recalculationService->addProductToOrder($orderId, $productId, $quantity, $versionContext);
                    } catch (ShopwareHttpException $e) {
                        throw $this->createProductCannotBeAddedException($productId, $orderId, $e);
                    }
                }

                /** @var OrderLineItemEntity|null $lineItemAfterRecalculation */
                $lineItemAfterRecalculation = $this->entityManager->findOneBy(
                    OrderLineItemDefinition::class,
                    [
                        'orderId' => $orderId,
                        'productId' => $productId,
                        'type' => LineItem::PRODUCT_LINE_ITEM_TYPE,
                    ],
                    $versionContext,
                );

                if ($lineItemAfterRecalculation === null) {
                    throw $this->createProductCannotBeAddedException($productId, $orderId);
                }
                if ($lineItemAfterRecalculation->getQuantity() !== $quantity) {
                    throw new ToolCallException(sprintf(
                        'Product quantity could not be set to %d in the order.',
                        $quantity,
                    ));
                }

                // Use system scope for merge to allow writing state-machine-state fields
                $context->scope(Context::SYSTEM_SCOPE, function(Context $context) use ($versionId): void {
                    $this->entityManager->merge(OrderDefinition::class, $versionId, $context);
                });
            });

            return ['success' => true];
        } catch (JsonApiErrorSerializable | ShopwareHttpException $e) {
            throw new ToolCallException(sprintf('Unable to set the product quantity in the order: %s', $e->getMessage()), 0, $e);
        }
    }

    // Shopware adds a product like a storefront cart does, which drops a product the sales channel of the order does not offer.
    private function createProductCannotBeAddedException(
        string $productId,
        string $orderId,
        ?ShopwareHttpException $shopwareException = null,
    ): ToolCallException {
        return new ToolCallException(
            sprintf(
                'Product \'%s\' could not be added to order \'%s\'%s. Only an active product that is visible in the sales channel of the order can be added, and of a product with variants only one of its variants.',
                $productId,
                $orderId,
                $shopwareException ? sprintf(' (%s)', $shopwareException->getMessage()) : '',
            ),
            0,
            $shopwareException,
        );
    }

    /**
     * @return list<string>
     */
    public function getRequiredAclPrivileges(): array
    {
        return [
            'order:read',
            'product:read',
            'order_line_item:read',
            // The tool adds the line item when the order does not contain the product yet.
            'order_line_item:create',
            'order_line_item:update',
        ];
    }
}
