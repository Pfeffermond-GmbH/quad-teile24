<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\StagedUpload;

use Pickware\GraphqlBundle\Execution\GraphQLExecutionContext;

/**
 * Implemented by the bundle that serves the GraphQL API and stores the staged uploads.
 */
interface StagedFileProvider
{
    public function getStagedFile(string $stagedUploadId, GraphQLExecutionContext $executionContext): StagedFile;
}
