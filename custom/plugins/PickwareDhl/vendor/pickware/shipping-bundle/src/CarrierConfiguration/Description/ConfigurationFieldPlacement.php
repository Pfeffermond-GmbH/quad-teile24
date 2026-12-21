<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\CarrierConfiguration\Description;

enum ConfigurationFieldPlacement: string
{
    case Fields = 'fields';
    // Next to the actions of the group, like the switch to the carrier's testing endpoint next to the credentials check.
    case Actions = 'actions';
}
