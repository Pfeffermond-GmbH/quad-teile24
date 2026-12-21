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
use Pickware\OAuthBundle\OAuth\AuthorizationService;
use Pickware\OAuthBundle\OAuth\Exception\AuthorizationRequestException;
use Pickware\OAuthBundle\OAuth\OAuthJsonResponse;
use Pickware\ShopwareExtensionsBundle\Context\ContextExtension;
use RuntimeException;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Validation\DataBag\RequestDataBag;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Annotation\Route;

#[AsController]
#[Route(defaults: ['_routeScope' => ['api']])]
class ConsentController
{
    public const CONSENT_SCREEN_CONFIGURATION_ROUTE_PATH = '/api/_action/pickware-oauth/get-consent-screen-configuration';
    public const APPROVE_AUTHORIZATION_REQUEST_ROUTE_PATH = '/api/_action/pickware-oauth/approve-authorization-request';

    public function __construct(
        private readonly AuthorizationService $authorizationService,
        private readonly FeatureFlagService $featureFlagService,
    ) {}

    #[Route(
        path: self::CONSENT_SCREEN_CONFIGURATION_ROUTE_PATH,
        methods: ['GET'],
    )]
    public function getConsentScreenConfiguration(
        #[MapQueryParameter(name: 'client_id')] ?string $clientId,
        #[MapQueryParameter(name: 'response_type')] ?string $responseType,
        #[MapQueryParameter(name: 'redirect_uri')] ?string $redirectUri,
        #[MapQueryParameter(name: 'scope')] ?string $scope,
        #[MapQueryParameter(name: 'code_challenge')] ?string $codeChallenge,
        #[MapQueryParameter(name: 'code_challenge_method')] ?string $codeChallengeMethod,
        Context $context,
    ): JsonResponse {
        if (!$this->featureFlagService->isActive(PickwareOAuthProdFeatureFlag::NAME)) {
            return OAuthJsonResponse::featureUnavailable();
        }

        try {
            $payload = $this->authorizationService->buildConsentPayload(
                $clientId ?? '',
                $responseType ?? '',
                $redirectUri ?? '',
                $scope ?? '',
                $codeChallenge ?? '',
                $codeChallengeMethod ?? '',
            );
        } catch (AuthorizationRequestException $exception) {
            return OAuthJsonResponse::error(
                $exception->getErrorCode(),
                $exception->getMessage(),
            );
        }

        return new JsonResponse($payload);
    }

    #[Route(
        path: self::APPROVE_AUTHORIZATION_REQUEST_ROUTE_PATH,
        methods: ['POST'],
    )]
    public function approveAuthorizationRequest(
        RequestDataBag $requestData,
        Context $context,
    ): JsonResponse {
        if (!$this->featureFlagService->isActive(PickwareOAuthProdFeatureFlag::NAME)) {
            return OAuthJsonResponse::featureUnavailable();
        }

        $clientId = (string) ($requestData->get('client_id') ?? '');
        $responseType = (string) ($requestData->get('response_type') ?? '');
        $redirectUri = (string) ($requestData->get('redirect_uri') ?? '');
        $scope = (string) ($requestData->get('scope') ?? '');
        $codeChallenge = (string) ($requestData->get('code_challenge') ?? '');
        $codeChallengeMethod = (string) ($requestData->get('code_challenge_method') ?? '');
        $state = (string) ($requestData->get('state') ?? '');
        /** @var list<string>|null $grantedScopes */
        $grantedScopes = $requestData->has('granted_scopes') ? array_values($requestData->all('granted_scopes')) : null;

        try {
            $userId = ContextExtension::getUserId($context);
        } catch (RuntimeException) {
            return OAuthJsonResponse::error(
                'access_denied',
                'This endpoint requires an authenticated admin user.',
                Response::HTTP_UNAUTHORIZED,
            );
        }

        try {
            $client = $this->authorizationService->validateAuthorizationRequest(
                $clientId,
                $responseType,
                $redirectUri,
                $codeChallenge,
                $codeChallengeMethod,
            );
            $scopes = $this->authorizationService->resolveGrantedScopes($client, $scope, $grantedScopes);
            $encryptedCode = $this->authorizationService->issueAuthorizationCode(
                $client,
                $userId,
                $redirectUri,
                $scopes,
                $codeChallenge,
                $codeChallengeMethod,
            );
        } catch (AuthorizationRequestException $exception) {
            return OAuthJsonResponse::error(
                $exception->getErrorCode(),
                $exception->getMessage(),
            );
        }

        return new JsonResponse([
            'redirectUrl' => $this->authorizationService->buildRedirectUrl($redirectUri, $encryptedCode, $state),
        ]);
    }
}
