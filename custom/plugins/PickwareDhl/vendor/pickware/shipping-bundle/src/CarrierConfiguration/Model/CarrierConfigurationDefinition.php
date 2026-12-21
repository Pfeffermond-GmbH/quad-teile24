<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\CarrierConfiguration\Model;

use Pickware\BusinessDomainBundle\BusinessDomain;
use Pickware\BusinessDomainBundle\Domain;
use Pickware\DalBundle\Field\NonUuidFkField;
use Pickware\ShippingBundle\Carrier\Model\CarrierDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\JsonField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\System\SalesChannel\SalesChannelDefinition;

/**
 * @extends EntityDefinition<CarrierConfigurationEntity>
 */
#[BusinessDomain(Domain::Shipping)]
class CarrierConfigurationDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'pickware_shipping_carrier_configuration';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return CarrierConfigurationEntity::class;
    }

    public function getCollectionClass(): string
    {
        return CarrierConfigurationCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new PrimaryKey()),
            (new NonUuidFkField(
                storageName: 'carrier_technical_name',
                propertyName: 'carrierTechnicalName',
                referenceClass: CarrierDefinition::class,
                referenceField: 'technicalName',
            ))->addFlags(new Required()),
            new ManyToOneAssociationField(
                propertyName: 'carrier',
                storageName: 'carrier_technical_name',
                referenceClass: CarrierDefinition::class,
                referenceField: 'technical_name',
            ),
            new FkField(
                storageName: 'sales_channel_id',
                propertyName: 'salesChannelId',
                referenceClass: SalesChannelDefinition::class,
            ),
            new ManyToOneAssociationField(
                propertyName: 'salesChannel',
                storageName: 'sales_channel_id',
                referenceClass: SalesChannelDefinition::class,
            ),
            (new StringField('configuration_key', 'configurationKey'))->addFlags(new Required()),
            (new JsonField('configuration_value', 'configurationValue'))->addFlags(new Required()),
        ]);
    }
}
