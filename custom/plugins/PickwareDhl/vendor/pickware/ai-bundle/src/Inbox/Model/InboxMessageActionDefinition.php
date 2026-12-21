<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Inbox\Model;

use Pickware\AiBundle\Agent\Model\AgentDefinition;
use Pickware\BusinessDomainBundle\BusinessDomain;
use Pickware\BusinessDomainBundle\Domain;
use Pickware\DalBundle\DalApiEndpointMethod;
use Pickware\DalBundle\DisableDalApiEndpoints;
use Pickware\DalBundle\Field\JsonTranslationField;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\DateTimeField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IntField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\JsonField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\System\User\UserDefinition;

/**
 * @extends EntityDefinition<InboxMessageActionEntity>
 */
#[DisableDalApiEndpoints(
    DalApiEndpointMethod::Create,
    DalApiEndpointMethod::Update,
    DalApiEndpointMethod::Delete,
    DalApiEndpointMethod::Clone,
)]
#[BusinessDomain(Domain::Ai)]
class InboxMessageActionDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'pickware_ai_inbox_message_action';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return InboxMessageActionEntity::class;
    }

    public function getCollectionClass(): string
    {
        return InboxMessageActionCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField(storageName: 'id', propertyName: 'id'))->addFlags(new PrimaryKey()),

            (new FkField(storageName: 'message_id', propertyName: 'messageId', referenceClass: InboxMessageDefinition::class))->addFlags(new Required()),
            new ManyToOneAssociationField(propertyName: 'message', storageName: 'message_id', referenceClass: InboxMessageDefinition::class),

            (new IntField(storageName: 'position', propertyName: 'position', minValue: 0))->addFlags(new Required()),
            (new StringField(storageName: 'technical_name', propertyName: 'technicalName'))->addFlags(new Required()),
            (new JsonTranslationField(storageName: 'label', propertyName: 'label'))->addFlags(new Required()),

            new FkField(storageName: 'target_agent_id', propertyName: 'targetAgentId', referenceClass: AgentDefinition::class),
            new ManyToOneAssociationField(propertyName: 'targetAgent', storageName: 'target_agent_id', referenceClass: AgentDefinition::class),

            (new JsonField(storageName: 'payload', propertyName: 'payload'))->addFlags(new Required()),

            new DateTimeField(storageName: 'performed_at', propertyName: 'performedAt'),
            // Without an association: nothing reads the performing user through this row.
            new FkField(storageName: 'performed_by_user_id', propertyName: 'performedByUserId', referenceClass: UserDefinition::class),
        ]);
    }
}
