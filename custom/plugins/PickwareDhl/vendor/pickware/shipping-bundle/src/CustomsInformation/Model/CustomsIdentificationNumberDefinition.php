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
use Pickware\ShippingBundle\Shipment\CustomsIdentificationNumberType;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\CascadeDelete;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

/**
 * @extends EntityDefinition<CustomsIdentificationNumberEntity>
 */
#[DisableDalApiEndpoints(DalApiEndpointMethod::Clone)]
#[BusinessDomain(Domain::Shipping)]
class CustomsIdentificationNumberDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'pickware_shipping_customs_identification_number';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return CustomsIdentificationNumberEntity::class;
    }

    public function getCollectionClass(): string
    {
        return CustomsIdentificationNumberCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new PrimaryKey(), new Required()),

            (new PhpEnumField('type', 'type', CustomsIdentificationNumberType::class))->addFlags(new Required()),
            (new StringField('issuer_country_iso_code', 'issuerCountryIsoCode', 2))->addFlags(new Required()),
            (new StringField('number', 'number'))->addFlags(new Required()),

            (new OneToManyAssociationField(
                propertyName: 'senderCustomsIdentificationNumbers',
                referenceClass: SenderCustomsIdentificationNumberDefinition::class,
                referenceField: 'customs_identification_number_id',
                localField: 'id',
            ))->addFlags(new CascadeDelete(cloneRelevant: false)),
            (new OneToManyAssociationField(
                propertyName: 'shippingMethodConfigCustomsIdentificationNumbers',
                referenceClass: ShippingMethodConfigCustomsIdentificationNumberDefinition::class,
                referenceField: 'customs_identification_number_id',
                localField: 'id',
            ))->addFlags(new CascadeDelete(cloneRelevant: false)),
            (new OneToManyAssociationField(
                propertyName: 'customerCustomsIdentificationNumbers',
                referenceClass: CustomerCustomsIdentificationNumberDefinition::class,
                referenceField: 'customs_identification_number_id',
                localField: 'id',
            ))->addFlags(new CascadeDelete(cloneRelevant: false)),
            (new OneToManyAssociationField(
                propertyName: 'orderAddressCustomsIdentificationNumbers',
                referenceClass: OrderAddressCustomsIdentificationNumberDefinition::class,
                referenceField: 'customs_identification_number_id',
                localField: 'id',
            ))->addFlags(new CascadeDelete(cloneRelevant: false)),
        ]);
    }
}
