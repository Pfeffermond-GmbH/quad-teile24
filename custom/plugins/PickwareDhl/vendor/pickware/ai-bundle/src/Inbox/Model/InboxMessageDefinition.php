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
use Pickware\AiBundle\Inbox\InboxMessageStateMachine;
use Pickware\BusinessDomainBundle\BusinessDomain;
use Pickware\BusinessDomainBundle\Domain;
use Pickware\DalBundle\DalApiEndpointMethod;
use Pickware\DalBundle\DisableDalApiEndpoints;
use Pickware\DalBundle\Field\JsonSerializableObjectField;
use Pickware\DalBundle\Field\JsonTranslationField;
use Pickware\DalBundle\Field\PhpEnumField;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\CascadeDelete;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\LongTextField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StateMachineStateField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\System\StateMachine\Aggregation\StateMachineState\StateMachineStateDefinition;
use Shopware\Core\System\User\UserDefinition;

/**
 * @extends EntityDefinition<InboxMessageEntity>
 */
#[DisableDalApiEndpoints(
    DalApiEndpointMethod::Create,
    DalApiEndpointMethod::Update,
    DalApiEndpointMethod::Delete,
    DalApiEndpointMethod::Clone,
)]
#[BusinessDomain(Domain::Ai)]
class InboxMessageDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'pickware_ai_inbox_message';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return InboxMessageEntity::class;
    }

    public function getCollectionClass(): string
    {
        return InboxMessageCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField(storageName: 'id', propertyName: 'id'))->addFlags(new PrimaryKey()),

            (new StringField(storageName: 'number', propertyName: 'number'))->addFlags(new Required()),
            (new PhpEnumField(storageName: 'type', propertyName: 'type', enumName: InboxMessageType::class))->addFlags(new Required()),
            (new JsonTranslationField(storageName: 'subject', propertyName: 'subject'))->addFlags(new Required()),
            new JsonTranslationField(storageName: 'summary', propertyName: 'summary'),
            (new LongTextField(storageName: 'body', propertyName: 'body'))->addFlags(new Required()),
            new JsonTranslationField(storageName: 'actions_description', propertyName: 'actionsDescription'),

            new FkField(storageName: 'agent_id', propertyName: 'agentId', referenceClass: AgentDefinition::class),
            new ManyToOneAssociationField(propertyName: 'agent', storageName: 'agent_id', referenceClass: AgentDefinition::class),
            (new JsonSerializableObjectField(
                storageName: 'agent_snapshot',
                propertyName: 'agentSnapshot',
                class: InboxMessageAgentSnapshot::class,
            ))->addFlags(new Required()),
            new StringField(storageName: 'run_id', propertyName: 'runId'),
            new StringField(storageName: 'chat_session_id', propertyName: 'chatSessionId'),

            (new StateMachineStateField(storageName: 'state_id', propertyName: 'stateId', stateMachineName: InboxMessageStateMachine::TECHNICAL_NAME))->addFlags(new Required()),
            new ManyToOneAssociationField(propertyName: 'state', storageName: 'state_id', referenceClass: StateMachineStateDefinition::class),

            new FkField(storageName: 'assigned_user_id', propertyName: 'assignedUserId', referenceClass: UserDefinition::class),
            new ManyToOneAssociationField(propertyName: 'assignedUser', storageName: 'assigned_user_id', referenceClass: UserDefinition::class),

            (new OneToManyAssociationField(propertyName: 'actions', referenceClass: InboxMessageActionDefinition::class, referenceField: 'message_id', localField: 'id'))->addFlags(new CascadeDelete()),
            (new OneToManyAssociationField(propertyName: 'steps', referenceClass: InboxMessageStepDefinition::class, referenceField: 'message_id', localField: 'id'))->addFlags(new CascadeDelete()),
            (new OneToManyAssociationField(propertyName: 'contextElements', referenceClass: InboxMessageContextElementDefinition::class, referenceField: 'message_id', localField: 'id'))->addFlags(new CascadeDelete()),
        ]);
    }
}
