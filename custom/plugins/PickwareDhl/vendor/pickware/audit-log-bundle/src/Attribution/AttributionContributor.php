<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AuditLogBundle\Attribution;

use Shopware\Core\Framework\Context;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Request;

#[AutoconfigureTag(self::TAG_NAME)]
interface AttributionContributor
{
    public const TAG_NAME = 'pickware_audit_log.attribution_contributor';

    public function contribute(Attribution $attribution, Request $request, Context $context): Attribution;
}
