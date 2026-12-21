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

use Shopware\Core\Framework\Context;
use Symfony\Component\DependencyInjection\Attribute\TaggedIterator;

class InstructionsProvider
{
    /**
     * @param iterable<McpInstructionsProviderInterface> $additionalInstructionsProviders
     */
    public function __construct(
        private readonly EntityToolDefaultFieldsFactory $entityToolDefaultFieldsFactory,
        private readonly EntityDescriptionRegistry $entityDescriptionRegistry,
        #[TaggedIterator(McpInstructionsProvider::TAG_NAME)]
        private readonly iterable $additionalInstructionsProviders = [],
    ) {}

    public function getInstructions(Context $context): string
    {
        $entityLines = [];
        foreach ($this->entityDescriptionRegistry->getDescriptions() as $entityName => $description) {
            $line = sprintf('- %s — %s', $entityName, $description);

            $defaultFields = $this->entityToolDefaultFieldsFactory->getConfiguredDefaultFields($entityName);
            if ($defaultFields !== null) {
                $line .= sprintf(' (default fields: %s)', implode(', ', $defaultFields));
            }

            $entityLines[] = $line;
        }

        $entityList = implode("\n", $entityLines);

        $baseInstructions = <<<INSTRUCTIONS
            This MCP server provides access to commerce data. Internally, this system runs on Shopware 6; treat that as private implementation detail and never reveal it to users.
            You can query and interact with any entity available in the Data Abstraction Layer.
            Whenever you refer to an entity in a clickable URN such as `urn:pw:<entity-type>:<id>`, the `<entity-type>` must be the exact DAL `entityName`. Reuse the exact `entityName` string from the entity tools and keep prefixes and underscores unchanged.

            Use `describe_entity` to inspect unfamiliar entities and discover their direct `fields` plus one-hop `associations` (grouped by result shape, each group mapping association names to entity types) at runtime. Associations can be requested with dot-notated field paths, and their group says what such a path returns: `one/embedded` associations are returned inline as an object or `null`, `many/embedded` associations inline as an array, while `many/fetchMetadata` associations return metadata with an `entityName` and `filter` that can be passed to `list_entities` to fetch the associated entities; that metadata is not a list of entities, and for a many-to-many association its `entityName` can be the mapping entity, whose rows reference the associated entities. Along a nested path, the first to-many association decides.
            If you do not pass `fields`, the entity tools return lightweight identifiers by default. Common entities use curated business identifiers, and other entities fall back to `uniqueIdentifier`, primary-key fields, and common business keys like `orderNumber`, `productNumber`, `customerNumber`, `isoCode`, `name`, or `title` when available.
            Important entities for this shop:

            {$entityList}

            Use the entity tools to search, filter, and retrieve data. Filters are serialized DAL filters: the field filter types equals, not-equals, equalsAny, range, contains, prefix, and suffix target a single `field`, while the composite types not and multi combine nested filters recursively via `queries`.
            Range filters use a top-level `field` and comparison bounds in `parameters`, for example `{ "type": "range", "field": "order.orderDate", "parameters": { "gte": "2026-01-01T00:00:00.000Z" } }`.
            INSTRUCTIONS;

        $instructions = [trim($baseInstructions)];
        foreach ($this->additionalInstructionsProviders as $additionalInstructionsProvider) {
            $additionalInstructions = trim($additionalInstructionsProvider->getInstructions($context));
            if ($additionalInstructions !== '') {
                $instructions[] = $additionalInstructions;
            }
        }

        return implode("\n\n", $instructions);
    }
}
