<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\AccessScope\Model;

use Pickware\BusinessDomainBundle\BusinessDomain;
use Pickware\BusinessDomainBundle\Domain;
use Pickware\DalBundle\DalApiEndpointMethod;
use Pickware\DalBundle\DisableCrudApiWrites;
use Pickware\GraphqlApiBundle\ApiTokenAccessScope\Model\PickwareGraphqlApiTokenAccessScopeDefinition;
use Pickware\GraphqlBundle\AccessScope\GraphQLAccessScope;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\BoolField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\JsonField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

/**
 * Persistent mirror of one registered
 * {@see GraphQLAccessScope} service.
 *
 * Reconciled lazily by the registry sync service after the global
 * stale marker fires. Token assignments
 * ({@see PickwareGraphqlApiTokenAccessScopeDefinition}) reference rows in
 * this table by `id`, while the registry itself looks up by
 * `technical_name`.
 *
 * @extends EntityDefinition<PickwareGraphqlAccessScopeEntity>
 */
#[DisableCrudApiWrites(
    DalApiEndpointMethod::Create,
    DalApiEndpointMethod::Update,
    DalApiEndpointMethod::Delete,
    DalApiEndpointMethod::Clone,
)]
#[BusinessDomain(Domain::System)]
class PickwareGraphqlAccessScopeDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'pickware_graphql_access_scope';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return PickwareGraphqlAccessScopeEntity::class;
    }

    public function getCollectionClass(): string
    {
        return PickwareGraphqlAccessScopeCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new PrimaryKey(), new Required()),
            (new StringField('technical_name', 'technicalName'))->addFlags(new Required()),
            (new JsonField('read_acl_privileges', 'readAclPrivileges'))->addFlags(new Required()),
            (new JsonField('write_acl_privileges', 'writeAclPrivileges'))->addFlags(new Required()),
            (new BoolField('deprecated', 'deprecated'))->addFlags(new Required()),
            new StringField('replacement_technical_name', 'replacementTechnicalName'),

            new OneToManyAssociationField(
                'tokenAssignments',
                PickwareGraphqlApiTokenAccessScopeDefinition::class,
                'access_scope_id',
                'id',
            ),
        ]);
    }
}
