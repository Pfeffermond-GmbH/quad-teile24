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

use Attribute;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Marks an MCP tool or guidance entry as intended for the Pickware AI agent runtime. It is hidden from
 * the listing and cannot be reached unless the current request identifies a Pickware AI agent (via the
 * X-Pickware-Ai-Agent-Id header). This keeps agent-only capabilities out of the listings of generic MCP
 * clients (e.g. ChatGPT or Claude) that would otherwise see them and fail when calling them.
 *
 * This is a visibility measure, not a security boundary: the header is not authenticated, so any caller
 * already holding an admin API token with the MCP server privilege can set it and reach the tool. Guard
 * anything that actually needs protecting with ACL privileges or feature flags instead.
 */
#[Exclude]
#[Attribute(Attribute::TARGET_CLASS)]
final class RequiresPickwareAiAgent {}
