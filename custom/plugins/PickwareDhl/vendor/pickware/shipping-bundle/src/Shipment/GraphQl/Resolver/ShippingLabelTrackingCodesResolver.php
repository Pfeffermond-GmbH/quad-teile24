<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Shipment\GraphQl\Resolver;

use Pickware\GraphqlBundle\Exposure\FieldResolver;
use Pickware\ShippingBundle\Shipment\Model\ShipmentEntity;
use Pickware\ShippingBundle\Shipment\Model\TrackingCodeEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use TheCodingMachine\GraphQLite\Annotations\Cost;

final class ShippingLabelTrackingCodesResolver implements FieldResolver
{
    public const EAGER_LOAD = ['trackingCodes'];

    /**
     * @return list<array{trackingCode: string, trackingUrl: ?string, direction: string}>
     */
    #[Cost(complexity: 1)]
    public function resolve(Entity $parent, array $arguments, Context $context): array
    {
        if (!$parent instanceof ShipmentEntity) {
            return [];
        }

        return array_values($parent->getTrackingCodes()->map(
            fn(TrackingCodeEntity $trackingCode) => [
                'trackingCode' => $trackingCode->getTrackingCode(),
                'trackingUrl' => $trackingCode->getTrackingUrl(),
                'direction' => $trackingCode->getShippingDirection()->value,
            ],
        ));
    }
}
