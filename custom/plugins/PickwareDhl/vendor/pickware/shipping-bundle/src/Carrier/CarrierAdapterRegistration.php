<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Carrier;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class CarrierAdapterRegistration
{
    /**
     * @param string[] $featureFlagNames
     */
    public function __construct(
        public readonly string $technicalName,
        public readonly array $featureFlagNames,
        public readonly AbstractCarrierAdapter $carrierAdapter,
        public readonly ?string $upsellNudgingFeatureFlagName = null,
    ) {}
}
