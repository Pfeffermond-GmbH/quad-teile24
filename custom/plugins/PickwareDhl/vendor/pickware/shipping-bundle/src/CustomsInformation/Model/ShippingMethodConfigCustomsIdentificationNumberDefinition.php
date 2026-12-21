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

use Pickware\BusinessDomainBundle\BusinessDomain;
use Pickware\BusinessDomainBundle\Domain;
use Pickware\DalBundle\DalApiEndpointMethod;
use Pickware\DalBundle\DisableDalApiEndpoints;
use Pickware\DalBundle\Field\PhpEnumField;
use Pickware\ShippingBundle\Config\Model\ShippingMethodConfigDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

/**
 * @extends EntityDefinition<ShippingMethodConfigCustomsIdentificationNumberEntity>
 */
#[DisableDalApiEndpoints(DalApiEndpointMethod::Clone)]
#[BusinessDomain(Domain::Shipping)]
class ShippingMethodConfigCustomsIdentificationNumberDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'pickware_shipping_shipping_method_customs_identification_number';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return ShippingMethodConfigCustomsIdentificationNumberEntity::class;
    }

    public function getCollectionClass(): string
    {
        return ShippingMethodConfigCustomsIdentificationNumberCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new PrimaryKey(), new Required()),

            (new FkField(
                'customs_identification_number_id',
                'customsIdentificationNumberId',
                CustomsIdentificationNumberDefinition::class,
                'id',
            ))->addFlags(new Required()),
            new ManyToOneAssociationField(
                propertyName: 'customsIdentificationNumber',
                storageName: 'customs_identification_number_id',
                referenceClass: CustomsIdentificationNumberDefinition::class,
                referenceField: 'id',
            ),

            (new FkField('shipping_method_config_id', 'shippingMethodConfigId', ShippingMethodConfigDefinition::class, 'id'))->addFlags(new Required()),
            new ManyToOneAssociationField(
                propertyName: 'shippingMethodConfig',
                storageName: 'shipping_method_config_id',
                referenceClass: ShippingMethodConfigDefinition::class,
                referenceField: 'id',
            ),

            (new PhpEnumField('address_role', 'addressRole', ShippingMethodConfigAddressRole::class))->addFlags(
                new Required(),
            ),
        ]);
    }
}
