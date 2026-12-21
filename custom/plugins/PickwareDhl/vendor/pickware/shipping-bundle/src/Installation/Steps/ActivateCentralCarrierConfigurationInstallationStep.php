<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Installation\Steps;

use Pickware\ShippingBundle\CarrierConfiguration\LegacyCarrierConfigurationMigrator;

class ActivateCentralCarrierConfigurationInstallationStep
{
    public function __construct(
        private readonly LegacyCarrierConfigurationMigrator $legacyCarrierConfigurationMigrator,
    ) {}

    public function execute(): void
    {
        $this->legacyCarrierConfigurationMigrator->migrateAllCarriers();
    }
}
