<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\ShopInformation;

use Pickware\AiBundle\Mcp\SystemConfig\McpSystemConfigReadAccess;

class ShopInformationMcpReadAccess implements McpSystemConfigReadAccess
{
    private const READABLE_CONFIG_KEYS = [
        'core.basicInformation.shopName',
        'core.basicInformation.email',
    ];

    public function isReadable(string $configKey): bool
    {
        return in_array($configKey, self::READABLE_CONFIG_KEYS, true);
    }
}
