<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\Controller;

use Pickware\GraphqlApiBundle\Authentication\GraphQLTokenResolver;
use Pickware\GraphqlApiBundle\StagedUpload\GraphQl\AccessScope\StagedUploadsAccessScope;
use Pickware\GraphqlApiBundle\StagedUpload\StagedUploadException;
use Pickware\GraphqlApiBundle\StagedUpload\StagedUploadService;
use Pickware\GraphqlBundle\Error\GraphQLUnauthorizedException;
use Pickware\HttpUtils\JsonApi\JsonApiError;
use Pickware\ValidationBundle\Annotation\UnvalidatedRequestAccess;
use Shopware\Core\Framework\Context;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
#[Route(defaults: ['_routeScope' => ['api']])]
final class StagedUploadController
{
    public const UPLOAD_ROUTE_NAME = 'api.pickware-graphql.staged-upload.upload';

    public function __construct(
        private readonly StagedUploadService $stagedUploadService,
        private readonly GraphQLTokenResolver $tokenResolver,
    ) {}

    #[UnvalidatedRequestAccess(
        reason: 'The body is the raw file content: the service checks its size and the MIME type detected from it '
            . 'against the staged upload, which only the integration that staged it can reach.',
    )]
    #[Route(
        path: '/api/graphql/staged-uploads/{stagedUploadId}',
        name: self::UPLOAD_ROUTE_NAME,
        methods: ['PUT'],
    )]
    public function upload(string $stagedUploadId, Request $request, Context $context): Response
    {
        try {
            $executionContext = $this->tokenResolver->resolve($context);
        } catch (GraphQLUnauthorizedException $exception) {
            return (new JsonApiError([
                'title' => 'Unauthorized',
                'detail' => $exception->getMessage(),
            ]))->toJsonApiErrorResponse(Response::HTTP_UNAUTHORIZED);
        }
        if (!$executionContext->accessScopes->hasWrite(StagedUploadsAccessScope::TECHNICAL_NAME)) {
            return (new JsonApiError([
                'title' => 'Forbidden',
                'detail' => sprintf('Uploading a file requires write access to the "%s" scope.', StagedUploadsAccessScope::TECHNICAL_NAME),
            ]))->toJsonApiErrorResponse(Response::HTTP_FORBIDDEN);
        }

        try {
            $this->stagedUploadService->upload(
                $stagedUploadId,
                $executionContext->integrationId,
                $request->getContent(true),
                $context,
            );
        } catch (StagedUploadException $exception) {
            return (new JsonApiError([
                'title' => 'Upload rejected',
                'detail' => $exception->getMessage(),
            ]))->toJsonApiErrorResponse(Response::HTTP_BAD_REQUEST);
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
