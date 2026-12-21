<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\StagedUpload\GraphQl\Mutation;

use Pickware\GraphqlBundle\Mutation\Input\GraphQLInputObject;
use Pickware\GraphqlBundle\Schema\Documentation\GraphQLDescription;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
#[GraphQLDescription('Input for `createStagedUpload`.')]
final readonly class CreateStagedUploadInput implements GraphQLInputObject
{
    public function __construct(
        #[GraphQLDescription('Name of the file, e.g. `invoice-4711.pdf`. At most 255 characters, without path separators.')]
        public string $fileName,
        #[GraphQLDescription('MIME type of the file. One of `application/pdf`, `image/jpeg` and `image/png`.')]
        public string $mimeType,
        #[GraphQLDescription('Exact size of the file in bytes. At most 20 MB (20971520 bytes).')]
        public int $fileSizeInBytes,
    ) {}
}
