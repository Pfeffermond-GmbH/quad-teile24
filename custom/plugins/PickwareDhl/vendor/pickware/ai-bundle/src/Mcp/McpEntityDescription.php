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

use Attribute;

/**
 * @see EntityDescriptionRegistry
 */
#[Attribute(Attribute::TARGET_CLASS)]
class McpEntityDescription
{
    /**
     * @param bool $supportsDirectFetch Whether the entity can be fetched directly through the MCP entity tools
     *     (`get_entity`, `list_entities`, `search_entities`). Set this to `false` for runtime-only entities that have
     *     no queryable database table: those tools then reject direct fetches and the entity can only be reached
     *     embedded through an association of a directly fetchable parent entity.
     */
    public function __construct(
        public readonly string $description,
        public readonly bool $supportsDirectFetch = true,
    ) {}
}
