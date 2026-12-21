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

use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Lets MCP tools that build their own SQL filter by associations whose rows are calculated per query instead of
 * stored. A regular repository search resolves such filters on its own.
 */
#[AutoconfigureTag]
interface VirtualAssociationFilterResolver
{
    /**
     * @param EntityDefinition<Entity> $ownerDefinition
     * @return ?list<string> the fields a filter may target on the association, or null when the owner has no virtual
     *     association of this name
     */
    public function getFilterFieldNames(EntityDefinition $ownerDefinition, string $associationName): ?array;

    /**
     * Replaces the criteria's filters on virtual associations with filters on stored fields of the entity that owns
     * the association. Filters on one association in the same filter list are resolved together.
     */
    public function resolveFilters(Criteria $criteria): void;
}
