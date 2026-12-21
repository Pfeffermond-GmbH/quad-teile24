<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp;

use ReflectionClass;
use Shopware\Core\Checkout\Customer\CustomerDefinition;
use Shopware\Core\Checkout\Order\Aggregate\OrderLineItem\OrderLineItemDefinition;
use Shopware\Core\Checkout\Order\OrderDefinition;
use Shopware\Core\Content\Product\ProductDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;

class EntityDescriptionRegistry
{
    /**
     * Descriptions for Shopware core entities. Core EntityDefinition classes cannot carry the
     * McpEntityDescription attribute, so we provide them here.
     *
     * @var array<string, string>
     */
    private const CORE_ENTITY_DESCRIPTIONS = [
        OrderDefinition::ENTITY_NAME => 'A customer order including line items, deliveries, payment and order state. Use orderDate/orderDateTime for business order dates such as order intake, sales periods, and fulfillment deadlines; createdAt is only the technical record creation timestamp.',
        OrderLineItemDefinition::ENTITY_NAME => 'A line item inside a customer order. For sales-period analyses, filter by the associated order.orderDate/orderDateTime rather than the line item createdAt timestamp.',
        ProductDefinition::ENTITY_NAME => 'A purchasable product or product variant in the shop\'s catalogue.',
        CustomerDefinition::ENTITY_NAME => 'A registered shop customer with their addresses and order history.',
    ];

    /** @var array<string, string>|null */
    private ?array $descriptions = null;

    public function __construct(
        private readonly DefinitionInstanceRegistry $definitionInstanceRegistry,
    ) {}

    /**
     * @return array<string, string>
     */
    public function getDescriptions(): array
    {
        if ($this->descriptions !== null) {
            return $this->descriptions;
        }

        $descriptions = self::CORE_ENTITY_DESCRIPTIONS;

        foreach ($this->definitionInstanceRegistry->getDefinitions() as $definition) {
            $reflection = new ReflectionClass($definition);
            $attributes = $reflection->getAttributes(McpEntityDescription::class);
            if ($attributes === []) {
                continue;
            }

            $descriptions[$definition->getEntityName()] = $attributes[0]->newInstance()->description;
        }

        ksort($descriptions);
        $this->descriptions = $descriptions;

        return $descriptions;
    }
}
