<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\StagedUpload\GraphQl\AccessScope;

use Pickware\GraphqlApiBundle\StagedUpload\Model\PickwareGraphqlStagedUploadDefinition;
use Pickware\GraphqlBundle\AccessScope\GraphQLAccessScope;

final class StagedUploadsAccessScope implements GraphQLAccessScope
{
    public const TECHNICAL_NAME = 'staged_uploads';

    public function technicalName(): string
    {
        return self::TECHNICAL_NAME;
    }

    public function readAclPrivileges(): array
    {
        return [PickwareGraphqlStagedUploadDefinition::ENTITY_NAME . ':read'];
    }

    public function writeAclPrivileges(): array
    {
        return [PickwareGraphqlStagedUploadDefinition::ENTITY_NAME . ':create'];
    }

    public function deprecated(): bool
    {
        return false;
    }

    public function replacementTechnicalName(): ?string
    {
        return null;
    }
}
