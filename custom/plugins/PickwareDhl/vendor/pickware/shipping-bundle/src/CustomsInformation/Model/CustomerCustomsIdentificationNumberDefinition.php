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
use Shopware\Core\Checkout\Customer\CustomerDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

/**
 * @extends EntityDefinition<CustomerCustomsIdentificationNumberEntity>
 */
#[DisableDalApiEndpoints(DalApiEndpointMethod::Clone)]
#[BusinessDomain(Domain::Shipping)]
class CustomerCustomsIdentificationNumberDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'pickware_shipping_customer_customs_identification_number';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return CustomerCustomsIdentificationNumberEntity::class;
    }

    public function getCollectionClass(): string
    {
        return CustomerCustomsIdentificationNumberCollection::class;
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

            (new FkField('customer_id', 'customerId', CustomerDefinition::class, 'id'))->addFlags(new Required()),
            new ManyToOneAssociationField(
                propertyName: 'customer',
                storageName: 'customer_id',
                referenceClass: CustomerDefinition::class,
                referenceField: 'id',
            ),
        ]);
    }
}
