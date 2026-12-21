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

/**
 * Implemented by MCP tools whose ACL privileges are granted through a feature permission of their own, so a role can
 * allow the tools it wants individually.
 *
 * A tool declares every entity it touches with every access level it needs, read access included: the feature
 * permission it produces is the complete set of privileges the tool needs to run, not an addition to privileges granted
 * elsewhere.
 *
 * The one exception is a write the tool performs in `Context::SYSTEM_SCOPE`: that write bypasses ACL, so declaring a
 * privilege for it would widen the role without enabling anything.
 */
interface AclPrivilegeRequiringMcpTool
{
    /**
     * @return list<string>
     */
    public function getRequiredAclPrivileges(): array;
}
