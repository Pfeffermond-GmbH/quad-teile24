<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\OAuth;

use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use League\OAuth2\Server\Repositories\ScopeRepositoryInterface;
use Pickware\OAuthBundle\Client\Model\PickwareOAuthClientDefinition;
use Pickware\OAuthBundle\Client\Model\PickwareOAuthClientEntity;
use RuntimeException;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class PickwareOAuthScopeRepository implements ScopeRepositoryInterface
{
    public const WRITE_SCOPE = 'write';

    /**
     * @param EntityRepository<EntityCollection<Entity>> $clientRepository
     */
    public function __construct(
        #[Autowire(service: PickwareOAuthClientDefinition::ENTITY_NAME . '.repository')]
        private readonly EntityRepository $clientRepository,
    ) {}

    /** @return list<string> */
    public function getRecognizedScopes(): array
    {
        // Removing a scope narrows CIMD clients that default to all recognized scopes and revokes their active OAuth state.
        return [self::WRITE_SCOPE];
    }

    /**
     * @param string $identifier
     */
    // Parameter types omitted for league/oauth2-server v8 compatibility (v8 interfaces are untyped).
    public function getScopeEntityByIdentifier($identifier): ?ScopeEntityInterface
    {
        if (!in_array($identifier, $this->getRecognizedScopes(), true)) {
            return null;
        }

        $scope = new PickwareOAuthScope();
        $scope->setIdentifier($identifier);

        return $scope;
    }

    /**
     * @param list<ScopeEntityInterface> $scopes
     * @param string $grantType
     * @param string|null $userIdentifier
     * @return list<ScopeEntityInterface>
     */
    // Parameter types omitted for league/oauth2-server v8 compatibility (v8 interfaces are untyped).
    public function finalizeScopes(
        array $scopes,
        $grantType,
        ClientEntityInterface $clientEntity,
        $userIdentifier = null,
        ?string $authCodeId = null,
    ): array {
        $context = Context::createDefaultContext();

        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('clientId', $clientEntity->getIdentifier()));

        /** @var PickwareOAuthClientEntity|null $client */
        $client = $this->clientRepository
            ->search($criteria, $context)
            ->first();

        if (!$client) {
            // Unreachable in normal flow because `validateClient` has already verified the
            // client. Throwing (rather than silently returning `[]`) ensures that a race —
            // e.g. the client being deleted between validation and finalization — fails the
            // token request loudly instead of silently issuing a token with no scopes. Mirrors
            // the missing-client behaviour in PickwareOAuthRefreshTokenRepository::persistNewRefreshToken.
            throw new RuntimeException(sprintf(
                'OAuth client with clientId "%s" not found while finalizing scopes.',
                $clientEntity->getIdentifier(),
            ));
        }

        return array_values(array_filter(
            $scopes,
            fn(ScopeEntityInterface $scope) => in_array($scope->getIdentifier(), $client->getAllowedScopes(), true),
        ));
    }
}
