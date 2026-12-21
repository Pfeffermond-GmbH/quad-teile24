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

use Doctrine\DBAL\Connection;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\RequestEvent;
use Nyholm\Psr7\Response as Psr7Response;
use Pickware\DalBundle\RetryableTransaction;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Pickware\OAuthBundle\FeatureFlag\PickwareOAuthProdFeatureFlag;
use Pickware\OAuthBundle\OAuth\AuthorizationServerFactory;
use Pickware\OAuthBundle\OAuth\OAuthJsonResponse;
use Psr\Http\Message\ResponseInterface;
use Shopware\Core\Framework\RateLimiter\Exception\RateLimitExceededException;
use Shopware\Core\Framework\RateLimiter\RateLimiter;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;
use Symfony\Bridge\PsrHttpMessage\HttpMessageFactoryInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Annotation\Route;

#[AsController]
#[Route(defaults: ['_routeScope' => ['api'], 'auth_required' => false])]
class TokenController
{
    public const ROUTE_PATH = '/api/_action/pickware-oauth/token';
    private const ISSUANCE_SAVEPOINT = 'pickware_oauth_token_issuance';

    public function __construct(
        private readonly AuthorizationServerFactory $authorizationServerFactory,
        #[Autowire(service: PsrHttpFactory::class)]
        private readonly HttpMessageFactoryInterface $psrHttpFactory,
        private readonly FeatureFlagService $featureFlagService,
        private readonly RateLimiter $rateLimiter,
        private readonly Connection $connection,
        private readonly RetryableTransaction $retryableTransaction,
        #[Autowire('%env(bool:default:defaults_bool_true:PICKWARE_OAUTH_RATE_LIMITING_ENABLED)%')]
        private readonly bool $isRateLimitingEnabled,
    ) {}

    #[Route(
        path: self::ROUTE_PATH,
        methods: ['POST'],
    )]
    public function token(Request $request): Response
    {
        if (!$this->featureFlagService->isActive(PickwareOAuthProdFeatureFlag::NAME)) {
            return OAuthJsonResponse::featureUnavailable();
        }

        if ($this->isRateLimitingEnabled) {
            try {
                $this->rateLimiter->ensureAccepted('pickware_oauth_token', $request->getClientIp() ?? 'unknown');
            } catch (RateLimitExceededException $exception) {
                return OAuthJsonResponse::error(
                    'temporarily_unavailable',
                    'Too many token requests. Please retry later.',
                    Response::HTTP_TOO_MANY_REQUESTS,
                    ['Retry-After' => max(1, $exception->getWaitTime())],
                );
            }
        }

        $psrRequest = $this->psrHttpFactory->createRequest($request);
        $psrResponse = $this->retryableTransaction->run($this->connection, function() use ($psrRequest): ResponseInterface {
            $server = $this->authorizationServerFactory->create();
            $issuingTokens = false;
            // League emits this after client authentication and replay checks but before persisting the refresh token.
            $server->getEmitter()->addListener(RequestEvent::ACCESS_TOKEN_ISSUED, function() use (&$issuingTokens): void {
                $this->connection->createSavepoint(self::ISSUANCE_SAVEPOINT);
                $issuingTokens = true;
            });

            try {
                return $server->respondToAccessTokenRequest($psrRequest, new Psr7Response());
            } catch (OAuthServerException $exception) {
                if ($issuingTokens) {
                    $this->connection->rollbackSavepoint(self::ISSUANCE_SAVEPOINT);
                }

                return $exception->generateHttpResponse(new Psr7Response());
            }
        });

        return new Response(
            (string) $psrResponse->getBody(),
            $psrResponse->getStatusCode(),
            $psrResponse->getHeaders(),
        );
    }
}
