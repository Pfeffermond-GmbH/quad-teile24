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
use Generator;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Flag;

/**
 * Marks a DAL field as hidden from the MCP entity tools. Hidden fields are never advertised by
 * `describe_entity`, never returned as default or explicitly requested fields, and cannot be used as
 * a filter or sort target. Use it to keep secrets (access tokens, credentials, signing secrets) out
 * of the AI's reach while keeping the rest of the entity queryable. As an attribute on an entity definition, it hides
 * the whole entity and every association pointing to it.
 */
#[Attribute(Attribute::TARGET_CLASS)]
class McpHidden extends Flag
{
    public function parse(): Generator
    {
        yield from [];
    }
}
