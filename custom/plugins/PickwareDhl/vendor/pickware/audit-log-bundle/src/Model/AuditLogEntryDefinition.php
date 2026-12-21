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
use Shopware\Core\Framework\DataAbstractionLayer\Field\DateTimeField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\CascadeDelete;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\JsonField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

/**
 * The audit log is written with DBAL only; `AuditLogWriteRestrictorSubscriber` rejects every DAL write.
 *
 * @extends EntityDefinition<AuditLogEntryEntity>
 */
#[DisableDalApiEndpoints(
    DalApiEndpointMethod::Create,
    DalApiEndpointMethod::Update,
    DalApiEndpointMethod::Delete,
    DalApiEndpointMethod::Clone,
)]
#[BusinessDomain(Domain::System)]
class AuditLogEntryDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'pickware_audit_log_entry';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return AuditLogEntryEntity::class;
    }

    public function getCollectionClass(): string
    {
        return AuditLogEntryCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField(storageName: 'id', propertyName: 'id'))->addFlags(new PrimaryKey(), new Required()),
            (new StringField(storageName: 'type', propertyName: 'type'))->addFlags(new Required()),
            new StringField(storageName: 'action', propertyName: 'action'),
            (new StringField(storageName: 'actor_type', propertyName: 'actorType'))->addFlags(new Required()),
            new IdField(storageName: 'actor_id', propertyName: 'actorId'),
            (new JsonField(storageName: 'actor_snapshot', propertyName: 'actorSnapshot'))->addFlags(new Required()),
            new StringField(storageName: 'via_type', propertyName: 'viaType'),
            new IdField(storageName: 'via_id', propertyName: 'viaId'),
            new JsonField(storageName: 'via_snapshot', propertyName: 'viaSnapshot'),
            new JsonField(storageName: 'context', propertyName: 'context'),
            new StringField(storageName: 'trace_id', propertyName: 'traceId'),
            (new DateTimeField(storageName: 'started_at', propertyName: 'startedAt'))->addFlags(new Required()),
            new DateTimeField(storageName: 'finished_at', propertyName: 'finishedAt'),

            (new OneToManyAssociationField(
                propertyName: 'entityChanges',
                referenceClass: AuditLogEntityChangeDefinition::class,
                referenceField: 'entry_id',
                localField: 'id',
            ))->addFlags(new CascadeDelete()),
        ]);
    }
}
