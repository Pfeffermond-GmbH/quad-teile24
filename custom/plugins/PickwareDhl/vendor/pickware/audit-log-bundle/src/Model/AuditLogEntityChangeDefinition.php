<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AuditLogBundle\Model;

use Pickware\BusinessDomainBundle\BusinessDomain;
use Pickware\BusinessDomainBundle\Domain;
use Pickware\DalBundle\DalApiEndpointMethod;
use Pickware\DalBundle\DisableDalApiEndpoints;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\JsonField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

/**
 * @extends EntityDefinition<AuditLogEntityChangeEntity>
 */
#[DisableDalApiEndpoints(
    DalApiEndpointMethod::Create,
    DalApiEndpointMethod::Update,
    DalApiEndpointMethod::Delete,
    DalApiEndpointMethod::Clone,
)]
#[BusinessDomain(Domain::System)]
class AuditLogEntityChangeDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'pickware_audit_log_entity_change';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return AuditLogEntityChangeEntity::class;
    }

    public function getCollectionClass(): string
    {
        return AuditLogEntityChangeCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField(storageName: 'id', propertyName: 'id'))->addFlags(new PrimaryKey(), new Required()),

            (new FkField(
                storageName: 'entry_id',
                propertyName: 'entryId',
                referenceClass: AuditLogEntryDefinition::class,
            ))->addFlags(new Required()),
            new ManyToOneAssociationField(
                propertyName: 'entry',
                storageName: 'entry_id',
                referenceClass: AuditLogEntryDefinition::class,
                referenceField: 'id',
                autoload: false,
            ),

            (new StringField(storageName: 'entity_name', propertyName: 'entityName'))->addFlags(new Required()),
            new IdField(storageName: 'entity_id', propertyName: 'entityId'),
            (new JsonField(storageName: 'primary_key', propertyName: 'primaryKey'))->addFlags(new Required()),
            (new StringField(storageName: 'operation', propertyName: 'operation'))->addFlags(new Required()),
        ]);
    }
}
