<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\ScheduledTask;

use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTask;

/**
 * Daily janitor for auto-registered clients that nobody has authorized.
 *
 * Third-party MCP clients may create rows on reconnect through DCR or CIMD, so without cleanup
 * the `pickware_oauth_client` table grows by one row per abandoned grant attempt.
 */
class CleanupUnusedDynamicClientsTask extends ScheduledTask
{
    public static function getTaskName(): string
    {
        return 'pickware_oauth.cleanup_unused_dynamic_clients';
    }

    public static function getDefaultInterval(): int
    {
        return 86400;
    }
}
