<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\Authentication;

use Pickware\DalBundle\EntityManager;
use Pickware\GraphqlApiBundle\ApiToken\Model\PickwareGraphqlApiTokenDefinition;
use Pickware\GraphqlApiBundle\ApiToken\Model\PickwareGraphqlApiTokenEntity;
use Pickware\GraphqlBundle\AccessScope\GraphQLAccessScopeSet;
use Pickware\GraphqlBundle\Error\GraphQLErrorFormatter;
use Pickware\GraphqlBundle\Error\GraphQLUnauthorizedException;
use Pickware\GraphqlBundle\Execution\GraphQLExecutionContext;
use Psr\Clock\ClockInterface;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Context;

/**
 * Translates the Shopware {@see Context} of an authenticated request
 * into a {@see GraphQLExecutionContext} after enforcing the wrapping
 * contract:
 *
 *  - the request must come from an Integration-based principal
 *    ({@see AdminApiSource} with `integrationId`); user-based admin
 *    sessions and other context sources are rejected upfront,
 *  - the integration must be wrapped by exactly one
 *    {@see PickwareGraphqlApiTokenDefinition} row,
 *  - the wrapping token must be active.
 *
 * Failures throw {@see GraphQLUnauthorizedException} with the same
 * generic message regardless of cause, so the wire never tells callers
 * whether the principal was unwrapped or merely deactivated. The
 * controller catches the exception and lets {@see GraphQLErrorFormatter}
 * surface it as a structured GraphQL error response.
 *
 * The resolved {@see GraphQLAccessScopeSet} mirrors the persisted
 * `pickware_graphql_api_token_access_scope` rows; tokens with zero
 * assignments still produce a context (introspection requires it),
 * but every protected field is denied by the resolver wrapper.
 */
final class GraphQLTokenResolver
{
    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly ClockInterface $clock,
    ) {}

    public function resolve(Context $shopwareContext): GraphQLExecutionContext
    {
        $integrationId = $this->extractIntegrationId($shopwareContext);
        $token = $this->loadActiveTokenForIntegration($integrationId, $shopwareContext);
        $accessScopes = $token->accessScopeSet();

        return new GraphQLExecutionContext(
            shopwareContext: $shopwareContext,
            accessScopes: $accessScopes,
            tokenId: $token->getId(),
            integrationId: $integrationId,
        );
    }

    private function extractIntegrationId(Context $shopwareContext): string
    {
        $source = $shopwareContext->getSource();
        if (!$source instanceof AdminApiSource) {
            throw GraphQLUnauthorizedException::nonWrappedPrincipal();
        }

        $integrationId = $source->getIntegrationId();
        if ($integrationId === null) {
            throw GraphQLUnauthorizedException::nonWrappedPrincipal();
        }

        return $integrationId;
    }

    private function loadActiveTokenForIntegration(
        string $integrationId,
        Context $shopwareContext,
    ): PickwareGraphqlApiTokenEntity {
        $token = $this->entityManager->findOneBy(
            PickwareGraphqlApiTokenDefinition::class,
            ['integrationId' => $integrationId],
            $shopwareContext,
            ['accessScopeAssignments.accessScope'],
        );

        if (!$token instanceof PickwareGraphqlApiTokenEntity) {
            throw GraphQLUnauthorizedException::nonWrappedPrincipal();
        }

        if (!$token->isActive()) {
            throw GraphQLUnauthorizedException::inactiveToken();
        }

        $supportAccessValidUntil = $token->getSupportAccessValidUntil();
        if ($supportAccessValidUntil !== null && $supportAccessValidUntil <= $this->clock->now()) {
            throw GraphQLUnauthorizedException::inactiveToken();
        }

        return $token;
    }
}
