<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\CarrierConfiguration;

enum CarrierConfigurationState: string
{
    // The carrier has no registered adapter, e.g. because its feature flag is off, so it cannot ship.
    case Inactive = 'inactive';
    // The installed release of the carrier does not support the central configuration yet, so it has its own settings.
    case AwaitingUpdate = 'awaitingUpdate';
    case NeedsNoConfiguration = 'needsNoConfiguration';
    case Unconfigured = 'unconfigured';
    // Configured, but no scope has a value for every required field.
    case Incomplete = 'incomplete';
    case Complete = 'complete';

    public function isOfferedForShippingLabels(): bool
    {
        return in_array($this, [self::AwaitingUpdate, self::NeedsNoConfiguration, self::Complete], true);
    }
}
