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

use Pickware\BusinessDomainBundle\BusinessDomain;
use Pickware\BusinessDomainBundle\Domain;
use Pickware\DalBundle\DalApiEndpointMethod;
use Pickware\DalBundle\DisableDalApiEndpoints;
use Pickware\DalBundle\Field\JsonTranslationField;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IntField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\LongTextField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

/**
 * @extends EntityDefinition<InboxMessageStepEntity>
 */
#[DisableDalApiEndpoints(
    DalApiEndpointMethod::Create,
    DalApiEndpointMethod::Update,
    DalApiEndpointMethod::Delete,
    DalApiEndpointMethod::Clone,
)]
#[BusinessDomain(Domain::Ai)]
class InboxMessageStepDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'pickware_ai_inbox_message_step';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return InboxMessageStepEntity::class;
    }

    public function getCollectionClass(): string
    {
        return InboxMessageStepCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField(storageName: 'id', propertyName: 'id'))->addFlags(new PrimaryKey()),

            (new FkField(storageName: 'message_id', propertyName: 'messageId', referenceClass: InboxMessageDefinition::class))->addFlags(new Required()),
            new ManyToOneAssociationField(propertyName: 'message', storageName: 'message_id', referenceClass: InboxMessageDefinition::class),

            (new IntField(storageName: 'position', propertyName: 'position', minValue: 0))->addFlags(new Required()),
            (new JsonTranslationField(storageName: 'label', propertyName: 'label'))->addFlags(new Required()),
            new LongTextField(storageName: 'description', propertyName: 'description'),
            new IntField(storageName: 'confidence_score', propertyName: 'confidenceScore', minValue: 0, maxValue: 100),
        ]);
    }
}
