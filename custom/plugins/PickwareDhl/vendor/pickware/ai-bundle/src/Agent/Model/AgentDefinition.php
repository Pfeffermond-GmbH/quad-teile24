<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent\Model;

use Pickware\BusinessDomainBundle\BusinessDomain;
use Pickware\BusinessDomainBundle\Domain;
use Pickware\DalBundle\DalApiEndpointMethod;
use Pickware\DalBundle\DisableDalApiEndpoints;
use Pickware\DalBundle\Field\JsonTranslationField;
use Shopware\Core\Framework\Api\Acl\Role\AclRoleDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\BoolField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\JsonField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\LongTextField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\System\Integration\IntegrationDefinition;

/**
 * @extends EntityDefinition<AgentEntity>
 */
#[DisableDalApiEndpoints(
    DalApiEndpointMethod::Create,
    DalApiEndpointMethod::Update,
    DalApiEndpointMethod::Delete,
    DalApiEndpointMethod::Clone,
)]
#[BusinessDomain(Domain::Ai)]
class AgentDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'pickware_ai_agent';

    // Wire contract: the Pickware AI runtime knows the hex form of this readable binary id as PICKWARE_AGENT_ID.
    public const PICKWARE_AGENT_ID_BIN = '__pckwr_pw_agent';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return AgentEntity::class;
    }

    public function getDefaults(): array
    {
        return [
            'emailTriggerEnabled' => false,
            'emailAttachmentsEnabled' => false,
        ];
    }

    public function getCollectionClass(): string
    {
        return AgentCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField(storageName: 'id', propertyName: 'id'))->addFlags(new PrimaryKey()),
            (new JsonTranslationField(storageName: 'label', propertyName: 'label'))->addFlags(new Required()),
            (new BoolField(storageName: 'active', propertyName: 'active'))->addFlags(new Required()),
            (new LongTextField(storageName: 'task', propertyName: 'task'))->addFlags(new Required()),
            new StringField(storageName: 'task_template_id', propertyName: 'taskTemplateId'),
            (new StringField(storageName: 'timezone', propertyName: 'timezone'))->addFlags(new Required()),
            new StringField(storageName: 'schedule_cron', propertyName: 'scheduleCron'),
            new JsonField(storageName: 'event_types', propertyName: 'eventTypes'),
            (new BoolField(storageName: 'email_trigger_enabled', propertyName: 'emailTriggerEnabled'))->addFlags(new Required()),
            (new BoolField(storageName: 'email_attachments_enabled', propertyName: 'emailAttachmentsEnabled'))->addFlags(new Required()),
            new FkField(storageName: 'integration_id', propertyName: 'integrationId', referenceClass: IntegrationDefinition::class),
            new OneToOneAssociationField(
                propertyName: 'integration',
                storageName: 'integration_id',
                referenceField: 'id',
                referenceClass: IntegrationDefinition::class,
                autoload: false,
            ),
            new FkField(storageName: 'acl_role_id', propertyName: 'aclRoleId', referenceClass: AclRoleDefinition::class),
            new OneToOneAssociationField(
                propertyName: 'aclRole',
                storageName: 'acl_role_id',
                referenceField: 'id',
                referenceClass: AclRoleDefinition::class,
                autoload: false,
            ),
        ]);
    }
}
