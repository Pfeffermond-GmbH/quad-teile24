<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\SystemConfig;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Implemented by the bundle that owns a system config key to make its value readable through the
 * `get_system_config_value` MCP tool. Only allow keys whose values are not confidential: no credentials, tokens or
 * bank details.
 */
#[AutoconfigureTag(self::DI_CONTAINER_TAG)]
interface McpSystemConfigReadAccess
{
    public const DI_CONTAINER_TAG = 'pickware_ai.mcp.system_config_read_access';

    public function isReadable(string $configKey): bool;
}
