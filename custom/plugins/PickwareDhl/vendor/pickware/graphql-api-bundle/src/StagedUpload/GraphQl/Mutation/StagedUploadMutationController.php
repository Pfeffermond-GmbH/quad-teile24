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

use Pickware\DalBundle\EntityManager;
use Pickware\GraphqlApiBundle\StagedUpload\GraphQl\AccessScope\StagedUploadsAccessScope;
use Pickware\GraphqlApiBundle\StagedUpload\Model\PickwareGraphqlStagedUploadDefinition;
use Pickware\GraphqlApiBundle\StagedUpload\Model\PickwareGraphqlStagedUploadEntity;
use Pickware\GraphqlApiBundle\StagedUpload\StagedUploadException;
use Pickware\GraphqlApiBundle\StagedUpload\StagedUploadService;
use Pickware\GraphqlBundle\AccessScope\RequiresGraphQLAccessScopes;
use Pickware\GraphqlBundle\Error\GraphQLValidationException;
use Pickware\GraphqlBundle\Execution\GraphQLExecutionContext;
use Pickware\GraphqlBundle\Mutation\MutationController;
use Shopware\Core\Framework\Context;
use TheCodingMachine\GraphQLite\Annotations\Mutation;

final class StagedUploadMutationController implements MutationController
{
    public function __construct(
        private readonly StagedUploadService $stagedUploadService,
        private readonly EntityManager $entityManager,
    ) {}

    #[Mutation(description: <<<'MD'
        Prepares the upload of a file that a later mutation takes, e.g. a document to attach. Declare the file's name,
        MIME type and exact size, then send the file as the raw body of a `PUT` request to the returned `uploadUrl`,
        authenticated like any other API request. The upload is rejected unless its content matches the declared MIME
        type and size. Pass the staged upload's `id` to the mutation that takes the file before `expiresAt`.
        MD)]
    #[RequiresGraphQLAccessScopes([StagedUploadsAccessScope::class])]
    public function createStagedUpload(
        CreateStagedUploadInput $input,
        GraphQLExecutionContext $executionContext,
        Context $context,
    ): PickwareGraphqlStagedUploadEntity {
        try {
            $stagedUploadId = $this->stagedUploadService->createStagedUpload(
                $executionContext->integrationId,
                $input->fileName,
                $input->mimeType,
                $input->fileSizeInBytes,
                $context,
            );
        } catch (StagedUploadException $exception) {
            throw new GraphQLValidationException($exception->getMessage(), previous: $exception);
        }

        return $this->entityManager->getByPrimaryKey(
            PickwareGraphqlStagedUploadDefinition::class,
            $stagedUploadId,
            $context,
        );
    }
}
