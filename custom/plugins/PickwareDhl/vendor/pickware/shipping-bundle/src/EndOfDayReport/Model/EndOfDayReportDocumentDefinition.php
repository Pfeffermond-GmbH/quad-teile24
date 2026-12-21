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
use Pickware\DocumentBundle\Document\Model\DocumentDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IntField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

/**
 * @extends EntityDefinition<EndOfDayReportDocumentEntity>
 */
#[BusinessDomain(Domain::Shipping)]
class EndOfDayReportDocumentDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'pickware_shipping_end_of_day_report_document';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return EndOfDayReportDocumentEntity::class;
    }

    public function getCollectionClass(): string
    {
        return EndOfDayReportDocumentCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new PrimaryKey(), new Required()),

            (new FkField('end_of_day_report_id', 'endOfDayReportId', EndOfDayReportDefinition::class))->addFlags(new Required()),
            new ManyToOneAssociationField('endOfDayReport', 'end_of_day_report_id', EndOfDayReportDefinition::class, 'id'),

            (new StringField('file_name', 'fileName'))->addFlags(new Required()),
            (new IntField('position', 'position'))->addFlags(new Required()),

            (new FkField('pdf_document_id', 'pdfDocumentId', DocumentDefinition::class))->addFlags(new Required()),
            new ManyToOneAssociationField('pdfDocument', 'pdf_document_id', DocumentDefinition::class, 'id'),
        ]);
    }
}
