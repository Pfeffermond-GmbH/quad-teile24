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

class CleanupExpiredOAuthArtifactsTask extends ScheduledTask
{
    public static function getTaskName(): string
    {
        // Keep the existing scheduled-task name so installed shops update the old row instead of creating a duplicate.
        return 'pickware_oauth.cleanup_expired_codes';
    }

    public static function getDefaultInterval(): int
    {
        return 86400;
    }
}
