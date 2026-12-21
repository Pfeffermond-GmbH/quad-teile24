<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\UserAuthorization\Controller;

use Pickware\OAuthBundle\UserAuthorization\UserAuthorizationsService;
use Pickware\ShopwareExtensionsBundle\Context\ContextExtension;
use Shopware\Core\Framework\Context;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Annotation\Route;

#[AsController]
#[Route(defaults: ['_routeScope' => ['api']])]
class UserAuthorizationsController
{
    public function __construct(
        private readonly UserAuthorizationsService $userAuthorizationsService,
    ) {}

    #[Route(
        path: '/api/_action/pickware-oauth/user-authorizations',
        defaults: ['_acl' => ['pickware_oauth_user_authorizations:read']],
        methods: ['GET'],
    )]
    public function listUserAuthorizations(Context $context): JsonResponse
    {
        $userId = ContextExtension::getUserId($context);
        $data = $this->userAuthorizationsService->listAuthorizationsForUser($userId, $context);

        return new JsonResponse(['data' => $data]);
    }

    #[Route(
        path: '/api/_action/pickware-oauth/user-authorizations/{clientId}',
        defaults: ['_acl' => ['pickware_oauth_user_authorizations:write']],
        requirements: ['clientId' => '[a-fA-F0-9]{32}'],
        methods: ['DELETE'],
    )]
    public function revokeUserAuthorization(string $clientId, Context $context): JsonResponse
    {
        $userId = ContextExtension::getUserId($context);
        $this->userAuthorizationsService->revokeAuthorizationForUser($userId, $clientId);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
