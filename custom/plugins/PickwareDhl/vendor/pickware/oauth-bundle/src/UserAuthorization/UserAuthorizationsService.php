<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\UserAuthorization;

use DateTimeImmutable;
use DateTimeInterface;
use Pickware\DalBundle\EntityManager;
use Pickware\OAuthBundle\OAuth\OAuthGrantRevoker;
use Pickware\OAuthBundle\PickwareOAuthRefreshToken\Model\PickwareOAuthRefreshTokenDefinition;
use Pickware\OAuthBundle\PickwareOAuthRefreshToken\Model\PickwareOAuthRefreshTokenEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\RangeFilter;

class UserAuthorizationsService
{
    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly OAuthGrantRevoker $grantRevoker,
    ) {}

    /**
     * Returns the non-expired authorizations with an active refresh token, grouped by client.
     *
     * For each client, scopes from active refresh tokens are merged. The authorization date is the
     * earliest non-expired refresh-token creation timestamp, including already-rotated tokens.
     *
     * @return list<array{
     *     clientId: string,
     *     clientPublicId: string,
     *     name: string,
     *     scopes: list<string>,
     *     authorizedAt: ?string,
     * }>
     */
    public function listAuthorizationsForUser(string $userId, Context $context): array
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('userId', $userId));
        $criteria->addFilter(new RangeFilter(
            'expiresAt',
            ['gt' => (new DateTimeImmutable())->format(DateTimeInterface::ATOM)],
        ));
        $criteria->addAssociation('client');

        $tokens = $this->entityManager->findBy(
            PickwareOAuthRefreshTokenDefinition::class,
            $criteria,
            $context,
        );

        $authorizationsByClient = [];
        /** @var PickwareOAuthRefreshTokenEntity $token */
        foreach ($tokens as $token) {
            $client = $token->getClient();
            $clientId = $client->getId();
            if (!isset($authorizationsByClient[$clientId])) {
                $authorizationsByClient[$clientId] = [
                    'clientId' => $clientId,
                    'clientPublicId' => $client->getClientId(),
                    'name' => $client->getName(),
                    'scopes' => [],
                    'authorizedAt' => $token->getCreatedAt(),
                    'hasActiveToken' => false,
                ];
            }

            if ($token->getRevokedAt() === null) {
                $authorizationsByClient[$clientId]['hasActiveToken'] = true;
                $authorizationsByClient[$clientId]['scopes'] = array_values(array_unique(array_merge(
                    $authorizationsByClient[$clientId]['scopes'],
                    $token->getScopes(),
                )));
            }

            $tokenCreatedAt = $token->getCreatedAt();
            $aggregatedAt = $authorizationsByClient[$clientId]['authorizedAt'];
            if ($tokenCreatedAt !== null && ($aggregatedAt === null || $tokenCreatedAt < $aggregatedAt)) {
                $authorizationsByClient[$clientId]['authorizedAt'] = $tokenCreatedAt;
            }
        }

        return array_map(
            static fn(array $entry) => [
                'clientId' => $entry['clientId'],
                'clientPublicId' => $entry['clientPublicId'],
                'name' => $entry['name'],
                'scopes' => $entry['scopes'],
                'authorizedAt' => $entry['authorizedAt']?->format(DateTimeInterface::ATOM),
            ],
            array_values(array_filter(
                $authorizationsByClient,
                static fn(array $entry) => $entry['hasActiveToken'],
            )),
        );
    }

    public function revokeAuthorizationForUser(string $userId, string $clientId): void
    {
        $this->grantRevoker->revokeForUserAndClient($userId, $clientId);
    }
}
