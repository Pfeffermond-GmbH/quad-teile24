<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\PickwareOAuthRefreshToken\Model;

use Pickware\BusinessDomainBundle\BusinessDomain;
use Pickware\BusinessDomainBundle\Domain;
use Pickware\DalBundle\DalApiEndpointMethod;
use Pickware\DalBundle\DisableCrudApiWrites;
use Pickware\OAuthBundle\Client\Model\PickwareOAuthClientDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\DateTimeField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ApiAware;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\JsonField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\System\User\UserDefinition;

/**
 * @extends EntityDefinition<PickwareOAuthRefreshTokenEntity>
 */
#[DisableCrudApiWrites(
    DalApiEndpointMethod::Create,
    DalApiEndpointMethod::Update,
    DalApiEndpointMethod::Delete,
    DalApiEndpointMethod::Clone,
)]
#[BusinessDomain(Domain::System)]
class PickwareOAuthRefreshTokenDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'pickware_oauth_refresh_token';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return PickwareOAuthRefreshTokenEntity::class;
    }

    public function getCollectionClass(): string
    {
        return PickwareOAuthRefreshTokenCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new PrimaryKey(), new Required()),
            (new StringField('token_hash', 'tokenHash', 64))->addFlags(new Required())->removeFlag(ApiAware::class),
            (new StringField('access_token_jti', 'accessTokenJti'))->addFlags(new Required())->removeFlag(ApiAware::class),

            (new FkField('pickware_oauth_client_id', 'pickwareOAuthClientId', PickwareOAuthClientDefinition::class))->addFlags(new Required()),
            new ManyToOneAssociationField('client', 'pickware_oauth_client_id', PickwareOAuthClientDefinition::class, 'id'),

            (new FkField('user_id', 'userId', UserDefinition::class))->addFlags(new Required()),
            new ManyToOneAssociationField('user', 'user_id', UserDefinition::class, 'id'),

            (new JsonField('scopes', 'scopes'))->addFlags(new Required()),
            new DateTimeField('revoked_at', 'revokedAt'),
            (new DateTimeField('expires_at', 'expiresAt'))->addFlags(new Required()),
        ]);
    }
}
