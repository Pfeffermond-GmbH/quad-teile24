<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\CustomsInformation\Model\Extension;

use Pickware\DalBundle\AbstractCompatibilityEntityExtension;
use Pickware\ShippingBundle\CustomsInformation\Model\CountrySpecificTariffNumberDefinition;
use Shopware\Core\Content\Product\ProductDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\CascadeDelete;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

class CountrySpecificTariffNumberProductExtension extends AbstractCompatibilityEntityExtension
{
    public const PROPERTY_NAME = 'pickwareShippingCountrySpecificTariffNumbers';

    public function extendFields(FieldCollection $collection): void
    {
        $collection->add(
            (new OneToManyAssociationField(
                propertyName: self::PROPERTY_NAME,
                referenceClass: CountrySpecificTariffNumberDefinition::class,
                referenceField: 'product_id',
                localField: 'id',
            ))->addFlags(new CascadeDelete(cloneRelevant: true)),
        );
    }

    public function getEntityDefinitionClassName(): string
    {
        return ProductDefinition::class;
    }
}
