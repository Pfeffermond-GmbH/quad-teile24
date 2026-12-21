<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\ApiTokenAccessScope\Model;

use Pickware\BusinessDomainBundle\BusinessDomain;
use Pickware\BusinessDomainBundle\Domain;
use Pickware\DalBundle\DalApiEndpointMethod;
use Pickware\DalBundle\DisableCrudApiWrites;
use Pickware\DalBundle\Field\PhpEnumField;
use Pickware\GraphqlApiBundle\AccessScope\Model\PickwareGraphqlAccessScopeDefinition;
use Pickware\GraphqlApiBundle\ApiToken\Model\PickwareGraphqlApiTokenDefinition;
use Pickware\GraphqlBundle\AccessScope\AccessLevel;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

/**
 * Token-to-scope assignment, one row per (token, scope, level); role sync
 * expands `write` rows to `read + write` ACL privileges.
 *
 * @extends EntityDefinition<PickwareGraphqlApiTokenAccessScopeEntity>
 */
#[DisableCrudApiWrites(
    DalApiEndpointMethod::Create,
    DalApiEndpointMethod::Update,
    DalApiEndpointMethod::Delete,
    DalApiEndpointMethod::Clone,
)]
#[BusinessDomain(Domain::System)]
class PickwareGraphqlApiTokenAccessScopeDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'pickware_graphql_api_token_access_scope';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return PickwareGraphqlApiTokenAccessScopeEntity::class;
    }

    public function getCollectionClass(): string
    {
        return PickwareGraphqlApiTokenAccessScopeCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new PrimaryKey(), new Required()),

            (new FkField('token_id', 'tokenId', PickwareGraphqlApiTokenDefinition::class))->addFlags(new Required()),
            new ManyToOneAssociationField('token', 'token_id', PickwareGraphqlApiTokenDefinition::class, 'id'),

            (new FkField('access_scope_id', 'accessScopeId', PickwareGraphqlAccessScopeDefinition::class))->addFlags(new Required()),
            new ManyToOneAssociationField('accessScope', 'access_scope_id', PickwareGraphqlAccessScopeDefinition::class, 'id'),

            (new PhpEnumField('access_level', 'accessLevel', AccessLevel::class))->addFlags(new Required()),
        ]);
    }
}
