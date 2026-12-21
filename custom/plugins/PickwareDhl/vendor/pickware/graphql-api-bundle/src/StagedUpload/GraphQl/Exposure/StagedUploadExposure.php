<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\StagedUpload\GraphQl\Exposure;

use LogicException;
use Pickware\GraphqlApiBundle\StagedUpload\GraphQl\AccessScope\StagedUploadsAccessScope;
use Pickware\GraphqlApiBundle\StagedUpload\GraphQl\Mutation\StagedUploadMutationController;
use Pickware\GraphqlApiBundle\StagedUpload\GraphQl\Resolver\StagedUploadUploadUrlResolver;
use Pickware\GraphqlApiBundle\StagedUpload\Model\PickwareGraphqlStagedUploadDefinition;
use Pickware\GraphqlBundle\Cache\ScalarKind;
use Pickware\GraphqlBundle\Exposure\AbstractEntityExposure;
use Pickware\GraphqlBundle\Exposure\AddedScalarField;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;

final class StagedUploadExposure extends AbstractEntityExposure
{
    // Optional because the exposure compiler pass instantiates exposures without the container to read their shape.
    public function __construct(
        private readonly ?StagedUploadUploadUrlResolver $uploadUrlResolver = null,
    ) {}

    public function definition(): string
    {
        return PickwareGraphqlStagedUploadDefinition::class;
    }

    public function typeName(): string
    {
        return 'StagedUpload';
    }

    public function description(): string
    {
        return <<<'MD'
            A file upload prepared by `createStagedUpload`. Send the file as the raw request body of a `PUT` request to
            `uploadUrl`, authenticated like any other API request, then pass the staged upload's `id` to the mutation
            that takes the file. The upload request does not count towards the rate limit. A staged upload belongs to the API token that created it and can no longer be used after
            `expiresAt`; a cleanup deletes it and its file some time later.
            MD;
    }

    public function fieldDescriptions(): array
    {
        return [
            'id' => 'ID of the staged upload. Pass it to the mutation that takes the file.',
            'fileName' => 'Name of the file, as declared on creation.',
            'mimeType' => 'MIME type of the file, as declared on creation. The uploaded content must be of this type.',
            'fileSizeInBytes' => 'Size of the file in bytes, as declared on creation. The uploaded content must have exactly this size.',
            'uploadedAt' => 'When the file was uploaded. Null until then.',
            'expiresAt' => 'Deadline for uploading and using the file. After it, the staged upload can no longer be used, and a cleanup deletes it and its file some time later.',
            'createdAt' => 'When the staged upload was created.',
        ];
    }

    /**
     * @return list<string>
     */
    public function allowListFields(): array
    {
        return [
            'id',
            'fileName',
            'mimeType',
            'fileSizeInBytes',
            'uploadedAt',
            'expiresAt',
            'createdAt',
        ];
    }

    public function addedScalarFields(): array
    {
        return [
            'uploadUrl' => new AddedScalarField(
                graphqlName: 'uploadUrl',
                kind: ScalarKind::String,
                nonNull: true,
                resolver: $this->uploadUrlResolver ?? new StagedUploadUploadUrlResolver(),
            ),
        ];
    }

    public function readAccessScopes(): array
    {
        return [StagedUploadsAccessScope::class];
    }

    public function readCriteriaFilters(Context $context): array
    {
        $source = $context->getSource();
        if (!$source instanceof AdminApiSource || $source->getIntegrationId() === null) {
            throw new LogicException('Staged uploads can only be read by an authenticated API token.');
        }

        return [new EqualsFilter('integrationId', $source->getIntegrationId())];
    }

    public function customMutations(): array
    {
        return [StagedUploadMutationController::class];
    }
}
