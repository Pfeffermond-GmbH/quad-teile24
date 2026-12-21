<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AuditLogBundle\FeatureFlag;

use Pickware\FeatureFlagBundle\ProductionFeatureFlag;

// Kill switch for the audit log's Administration only: it is active everywhere, and the recording runs regardless of it.
class AuditLogProdFeatureFlag extends ProductionFeatureFlag
{
    public const NAME = 'pickware-audit-log.prod.audit-log';

    public function __construct()
    {
        parent::__construct(name: self::NAME, isActiveOnPremises: true);
    }
}
