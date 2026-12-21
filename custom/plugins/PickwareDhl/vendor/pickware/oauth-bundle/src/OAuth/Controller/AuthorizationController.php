<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\OAuth\Controller;

use Pickware\FeatureFlagBundle\FeatureFlagService;
use Pickware\OAuthBundle\FeatureFlag\PickwareOAuthProdFeatureFlag;
use Pickware\OAuthBundle\OAuth\OAuthJsonResponse;
use Pickware\OAuthBundle\OAuth\PickwareOAuthUrls;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Annotation\Route;

#[AsController]
#[Route(defaults: ['_routeScope' => ['api'], 'auth_required' => false])]
class AuthorizationController
{
    public const ROUTE_PATH = '/api/_action/pickware-oauth/authorize';

    public function __construct(
        #[Autowire(param: 'shopware_administration.path_name')]
        private readonly string $administrationPathName,
        private readonly PickwareOAuthUrls $urls,
        private readonly FeatureFlagService $featureFlagService,
    ) {}

    #[Route(
        path: self::ROUTE_PATH,
        methods: ['GET'],
    )]
    public function authorize(
        #[MapQueryParameter(name: 'client_id')] ?string $clientId,
        #[MapQueryParameter(name: 'redirect_uri')] ?string $redirectUri,
        #[MapQueryParameter(name: 'response_type')] ?string $responseType,
        #[MapQueryParameter(name: 'scope')] ?string $scope,
        #[MapQueryParameter(name: 'state')] ?string $state,
        #[MapQueryParameter(name: 'code_challenge')] ?string $codeChallenge,
        #[MapQueryParameter(name: 'code_challenge_method')] ?string $codeChallengeMethod,
    ): JsonResponse|RedirectResponse {
        if (!$this->featureFlagService->isActive(PickwareOAuthProdFeatureFlag::NAME)) {
            return OAuthJsonResponse::featureUnavailable();
        }

        $filteredParams = array_filter(
            [
                'client_id' => $clientId,
                'redirect_uri' => $redirectUri,
                'response_type' => $responseType,
                'scope' => $scope,
                'state' => $state,
                'code_challenge' => $codeChallenge,
                'code_challenge_method' => $codeChallengeMethod,
            ],
            static fn(?string $value): bool => $value !== null,
        );
        $queryString = http_build_query($filteredParams);
        // The hash route is built by Shopware's admin module factory: it splits the module
        // name on `-` and joins the segments with `/`, then appends the route's path. So the
        // module `pickware-oauth` with route path `authorize` is reachable at
        // `#/pickware/oauth/authorize` — not `#/pickware-oauth/authorize`.
        $redirectUrl = $this->urls->getBasePath() . '/' . $this->administrationPathName . '#/pickware/oauth/authorize?' . $queryString;

        return new RedirectResponse($redirectUrl, Response::HTTP_FOUND);
    }
}
