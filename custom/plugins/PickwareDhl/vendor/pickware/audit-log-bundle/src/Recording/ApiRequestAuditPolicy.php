<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AuditLogBundle\Recording;

use Pickware\AuditLogBundle\Attribution\Attribution;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Request;

/**
 * Decides which admin API requests are audited. A request is audited when any policy returns a scope for it.
 */
#[AutoconfigureTag(self::TAG_NAME)]
interface ApiRequestAuditPolicy
{
    public const TAG_NAME = 'pickware_audit_log.api_request_audit_policy';

    public function getAuditLogScope(Request $request, Attribution $attribution): ?AuditLogScope;
}
