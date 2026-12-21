<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\Diagnostics\ScheduledTask;

use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTask;

final class RemoveOldGraphQLRequestDiagnosticLogsTask extends ScheduledTask
{
    public static function getTaskName(): string
    {
        return 'pickware.graphql_api.remove_old_request_diagnostic_logs_task';
    }

    public static function getDefaultInterval(): int
    {
        return 28800;
    }
}
