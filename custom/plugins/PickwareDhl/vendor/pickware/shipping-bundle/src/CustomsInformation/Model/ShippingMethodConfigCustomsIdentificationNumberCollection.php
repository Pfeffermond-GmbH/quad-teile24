<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\CustomsInformation\Model;

use Pickware\ShippingBundle\Shipment\CustomsIdentificationNumber;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @extends EntityCollection<ShippingMethodConfigCustomsIdentificationNumberEntity>
 */
class ShippingMethodConfigCustomsIdentificationNumberCollection extends EntityCollection
{
    /**
     * @return list<CustomsIdentificationNumber>
     */
    public function asCustomsIdentificationNumbers(): array
    {
        return array_values($this->map(
            fn(ShippingMethodConfigCustomsIdentificationNumberEntity $link) => $link->getCustomsIdentificationNumber()->toCustomsIdentificationNumber(),
        ));
    }

    protected function getExpectedClass(): string
    {
        return ShippingMethodConfigCustomsIdentificationNumberEntity::class;
    }
}
