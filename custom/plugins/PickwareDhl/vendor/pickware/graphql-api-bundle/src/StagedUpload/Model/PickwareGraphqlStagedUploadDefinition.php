<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\StagedUpload\Model;

use Pickware\BusinessDomainBundle\BusinessDomain;
use Pickware\BusinessDomainBundle\Domain;
use Pickware\DalBundle\DalApiEndpointMethod;
use Pickware\DalBundle\DisableDalApiEndpoints;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\CreatedAtField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\DateTimeField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IntField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\UpdatedAtField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

/**
 * @extends EntityDefinition<PickwareGraphqlStagedUploadEntity>
 */
#[DisableDalApiEndpoints(
    DalApiEndpointMethod::Create,
    DalApiEndpointMethod::Update,
    DalApiEndpointMethod::Delete,
    DalApiEndpointMethod::Clone,
)]
#[BusinessDomain(Domain::System)]
class PickwareGraphqlStagedUploadDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'pickware_graphql_staged_upload';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return PickwareGraphqlStagedUploadEntity::class;
    }

    public function getCollectionClass(): string
    {
        return PickwareGraphqlStagedUploadCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new PrimaryKey(), new Required()),
            // No foreign key: a staged upload outlives its integration until it expires, so its file is removed with it.
            (new IdField('integration_id', 'integrationId'))->addFlags(new Required()),
            (new StringField('file_name', 'fileName'))->addFlags(new Required()),
            (new StringField('mime_type', 'mimeType'))->addFlags(new Required()),
            (new IntField('file_size_in_bytes', 'fileSizeInBytes', minValue: 1))->addFlags(new Required()),
            new DateTimeField('uploaded_at', 'uploadedAt'),
            (new DateTimeField('expires_at', 'expiresAt'))->addFlags(new Required()),
            new CreatedAtField(),
            new UpdatedAtField(),
        ]);
    }
}
