<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\Client\Model;

use Pickware\BusinessDomainBundle\BusinessDomain;
use Pickware\BusinessDomainBundle\Domain;
use Pickware\DalBundle\DalApiEndpointMethod;
use Pickware\DalBundle\DisableCrudApiWrites;
use Pickware\DalBundle\Field\PhpEnumField;
use Pickware\OAuthBundle\Client\ClientRegistrationType;
use Pickware\OAuthBundle\PickwareOAuthAuthorizationCode\Model\PickwareOAuthAuthorizationCodeDefinition;
use Pickware\OAuthBundle\PickwareOAuthRefreshToken\Model\PickwareOAuthRefreshTokenDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\BoolField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\DateTimeField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ApiAware;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\CascadeDelete;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ListField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\LongTextField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

/**
 * @extends EntityDefinition<PickwareOAuthClientEntity>
 */
#[DisableCrudApiWrites(
    DalApiEndpointMethod::Create,
    DalApiEndpointMethod::Update,
    DalApiEndpointMethod::Delete,
    DalApiEndpointMethod::Clone,
)]
#[BusinessDomain(Domain::System)]
class PickwareOAuthClientDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'pickware_oauth_client';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return PickwareOAuthClientEntity::class;
    }

    public function getCollectionClass(): string
    {
        return PickwareOAuthClientCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new PrimaryKey()),
            (new StringField('name', 'name'))->addFlags(new Required()),
            (new StringField('client_id', 'clientId'))->addFlags(new Required()),
            (new StringField('client_secret_hash', 'clientSecretHash'))->removeFlag(ApiAware::class),
            (new ListField('redirect_uris', 'redirectUris', StringField::class))->addFlags(new Required()),
            (new ListField('allowed_scopes', 'allowedScopes', StringField::class))->addFlags(new Required()),
            (new BoolField('is_active', 'isActive'))->addFlags(new Required()),
            (new StringField('token_endpoint_auth_method', 'tokenEndpointAuthMethod'))->addFlags(new Required()),
            new LongTextField('jwks_uri', 'jwksUri'),
            new StringField('token_endpoint_auth_signing_alg', 'tokenEndpointAuthSigningAlg'),
            new PhpEnumField('registration_type', 'registrationType', ClientRegistrationType::class),
            // CIMD bookkeeping: SHA-256 hex digest of the last fetched metadata-document body
            // and the timestamp of that fetch. Lets the synchronizer skip writes when nothing
            // changed and lets operator tooling surface "last updated" info per CIMD client.
            new StringField('cimd_document_hash', 'cimdDocumentHash'),
            new DateTimeField('cimd_last_fetched_at', 'cimdLastFetchedAt'),

            // RFC 7591 §2 client metadata, optional and populated primarily by Dynamic Client
            // Registration. ApiAware so the operator-facing client detail view can render them.
            new StringField('software_id', 'softwareId'),
            new StringField('software_version', 'softwareVersion'),
            new LongTextField('logo_uri', 'logoUri'),
            new LongTextField('client_uri', 'clientUri'),
            new LongTextField('tos_uri', 'tosUri'),
            new LongTextField('policy_uri', 'policyUri'),
            new ListField('contacts', 'contacts', StringField::class),

            (new OneToManyAssociationField('authorizationCodes', PickwareOAuthAuthorizationCodeDefinition::class, 'pickware_oauth_client_id', 'id'))->addFlags(new CascadeDelete()),
            (new OneToManyAssociationField('refreshTokens', PickwareOAuthRefreshTokenDefinition::class, 'pickware_oauth_client_id', 'id'))->addFlags(new CascadeDelete()),
        ]);
    }
}
