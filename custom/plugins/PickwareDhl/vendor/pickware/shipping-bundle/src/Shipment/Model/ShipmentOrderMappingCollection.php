<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Shipment\Model;

use Closure;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @extends EntityCollection<ShipmentOrderMappingEntity>
 *
 * @method void add(ShipmentOrderMappingEntity $entity)
 * @method void set(string $key, ShipmentOrderMappingEntity $entity)
 * @method ShipmentOrderMappingEntity[] getIterator()
 * @method ShipmentOrderMappingEntity[] getElements()
 * @method ShipmentOrderMappingEntity|null get(string $key)
 * @method ShipmentOrderMappingEntity|null first()
 * @method ShipmentOrderMappingEntity|null last()
 * @method ShipmentOrderMappingCollection filter(Closure $closure)
 * @method mixed[] map(Closure $closure)
 */
class ShipmentOrderMappingCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return ShipmentOrderMappingEntity::class;
    }
}
