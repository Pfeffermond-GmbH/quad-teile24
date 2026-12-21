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

use Pickware\BusinessDomainBundle\BusinessDomain;
use Pickware\BusinessDomainBundle\Domain;
use Pickware\DocumentBundle\Document\Model\DocumentDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\Framework\DataAbstractionLayer\MappingEntityDefinition;

#[BusinessDomain(Domain::Shipping)]
class DocumentShipmentMappingDefinition extends MappingEntityDefinition
{
    public const ENTITY_NAME = 'pickware_shipping_document_shipment_mapping';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new FkField('shipment_id', 'shipmentId', ShipmentDefinition::class))->addFlags(new Required(), new PrimaryKey()),
            (new FkField('document_id', 'documentId', DocumentDefinition::class))->addFlags(new Required(), new PrimaryKey()),
            new ManyToOneAssociationField('shipment', 'shipment_id', ShipmentDefinition::class),
            new ManyToOneAssociationField('document', 'document_id', DocumentDefinition::class),
        ]);
    }
}
