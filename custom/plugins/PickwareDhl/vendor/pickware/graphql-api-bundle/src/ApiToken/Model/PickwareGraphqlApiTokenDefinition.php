<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\ApiToken\Model;

use Pickware\BusinessDomainBundle\BusinessDomain;
use Pickware\BusinessDomainBundle\Domain;
use Pickware\DalBundle\DalApiEndpointMethod;
use Pickware\DalBundle\DisableCrudApiWrites;
use Pickware\GraphqlApiBundle\ApiTokenAccessScope\Model\PickwareGraphqlApiTokenAccessScopeDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\BoolField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\CreatedAtField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\DateTimeField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\System\Integration\IntegrationDefinition;
use Shopware\Core\System\User\UserDefinition;

/**
 * Persistent metadata for one Pickware GraphQL API token. Each row wraps
 * exactly one Shopware {@see IntegrationDefinition} that supplies the
 * actual access key / secret used at request time.
 *
 * The dedicated role used for ACL enforcement is intentionally not
 * persisted here. It is derived from the wrapped integration during
 * role sync so the GraphQL persistence layer can be dropped and rebuilt
 * without losing the role binding.
 *
 * @extends EntityDefinition<PickwareGraphqlApiTokenEntity>
 */
#[DisableCrudApiWrites(
    DalApiEndpointMethod::Create,
    DalApiEndpointMethod::Update,
    DalApiEndpointMethod::Delete,
    DalApiEndpointMethod::Clone,
)]
#[BusinessDomain(Domain::System)]
class PickwareGraphqlApiTokenDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'pickware_graphql_api_token';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return PickwareGraphqlApiTokenEntity::class;
    }

    public function getCollectionClass(): string
    {
        return PickwareGraphqlApiTokenCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new PrimaryKey(), new Required()),
            (new StringField('name', 'name'))->addFlags(new Required()),

            (new FkField('integration_id', 'integrationId', IntegrationDefinition::class))->addFlags(new Required()),
            new ManyToOneAssociationField('integration', 'integration_id', IntegrationDefinition::class, 'id'),

            (new BoolField('active', 'active'))->addFlags(new Required()),
            // The integration's own access key while the token is deactivated: the integration carries a random one then.
            new StringField('deactivated_access_key', 'deactivatedAccessKey'),

            new FkField('created_by_id', 'createdById', UserDefinition::class),
            new ManyToOneAssociationField('createdBy', 'created_by_id', UserDefinition::class, 'id'),

            new IdField('support_grant_id', 'supportGrantId'),
            new DateTimeField('support_access_valid_until', 'supportAccessValidUntil'),
            // Not Required: other bundles create token rows without it, and the column defaults to "no write".
            new BoolField('support_access_write_granted', 'supportAccessWriteGranted'),

            new OneToManyAssociationField(
                'accessScopeAssignments',
                PickwareGraphqlApiTokenAccessScopeDefinition::class,
                'token_id',
                'id',
            ),

            new CreatedAtField(),
        ]);
    }
}
