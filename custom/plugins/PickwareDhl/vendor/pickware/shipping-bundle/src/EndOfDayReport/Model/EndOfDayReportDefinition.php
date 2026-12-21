<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\EndOfDayReport\Model;

use Pickware\BusinessDomainBundle\BusinessDomain;
use Pickware\BusinessDomainBundle\Domain;
use Pickware\ShippingBundle\Carrier\Model\CarrierDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\DateTimeField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\CascadeDelete;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IntField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\JsonField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\System\User\UserDefinition;

/**
 * @extends EntityDefinition<EndOfDayReportEntity>
 */
#[BusinessDomain(Domain::Shipping)]
class EndOfDayReportDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'pickware_shipping_end_of_day_report';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return EndOfDayReportEntity::class;
    }

    public function getCollectionClass(): string
    {
        return EndOfDayReportCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new PrimaryKey(), new Required()),
            (new StringField('carrier_technical_name', 'carrierTechnicalName'))->addFlags(new Required()),
            new ManyToOneAssociationField('carrier', 'carrier_technical_name', CarrierDefinition::class, 'technical_name'),
            (new DateTimeField('from_date', 'fromDate'))->addFlags(new Required()),
            (new DateTimeField('to_date', 'toDate'))->addFlags(new Required()),
            (new StringField('status', 'status'))->addFlags(new Required()),
            new IntField('confirmed_shipment_count', 'confirmedShipmentCount'),
            new JsonField('errors', 'errors'),

            (new OneToManyAssociationField('documents', EndOfDayReportDocumentDefinition::class, 'end_of_day_report_id'))
                ->addFlags(new CascadeDelete()),

            new FkField('created_by_id', 'createdById', UserDefinition::class),
            new ManyToOneAssociationField('createdBy', 'created_by_id', UserDefinition::class, 'id'),
        ]);
    }
}
