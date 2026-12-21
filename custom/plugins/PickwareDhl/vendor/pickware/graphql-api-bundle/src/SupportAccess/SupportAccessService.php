<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\SupportAccess;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Pickware\DalBundle\EntityManager;
use Pickware\GraphqlApiBundle\AccessScope\Model\PickwareGraphqlAccessScopeDefinition;
use Pickware\GraphqlApiBundle\AccessScope\Model\PickwareGraphqlAccessScopeEntity;
use Pickware\GraphqlApiBundle\ApiToken\Model\PickwareGraphqlApiTokenDefinition;
use Pickware\GraphqlApiBundle\ApiToken\Model\PickwareGraphqlApiTokenEntity;
use Pickware\GraphqlApiBundle\ApiToken\ScopeAssignmentInput;
use Pickware\GraphqlApiBundle\ApiToken\TokenCredentials;
use Pickware\GraphqlApiBundle\ApiToken\TokenManagementService;
use Pickware\GraphqlApiBundle\Sync\AccessScopeRegistrySyncService;
use Pickware\GraphqlBundle\AccessScope\AccessLevel;
use Psr\Clock\ClockInterface;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\RangeFilter;

class SupportAccessService
{
    private const TOKEN_NAME = 'Pickware Support Access';

    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly SupportGrantVerifier $grantVerifier,
        private readonly TokenManagementService $tokenManagementService,
        private readonly AccessScopeRegistrySyncService $accessScopeRegistrySync,
        private readonly ClockInterface $clock,
    ) {}

    public function redeemGrant(string $encodedGrant, Context $context): TokenCredentials
    {
        $grant = $this->grantVerifier->verify($encodedGrant);
        $alreadyRedeemed = $this->entityManager->findOneBy(
            PickwareGraphqlApiTokenDefinition::class,
            ['supportGrantId' => $grant->getId()],
            $context,
        );
        if ($alreadyRedeemed !== null) {
            throw SupportAccessException::grantAlreadyRedeemed($grant->getId());
        }

        try {
            return $this->tokenManagementService->createSupportToken(
                self::TOKEN_NAME,
                $this->resolveAssignments($grant->getAccessLevel(), $context),
                $grant,
                $context,
            );
        } catch (UniqueConstraintViolationException $exception) {
            // Two redemptions of the same grant can both pass the check above; the unique key on the grant id is what
            // actually keeps a grant single-use, so the losing request reports the same rejection as a late one.
            throw SupportAccessException::grantAlreadyRedeemed($grant->getId(), $exception);
        }
    }

    public function isApiAccessGrantedFor(Context $context): bool
    {
        return $this->findUnexpiredSupportToken($context) !== null;
    }

    public function isMutationAccessGrantedFor(Context $context): bool
    {
        return $this->findUnexpiredSupportToken($context)?->isSupportAccessWriteGranted() === true;
    }

    public function deleteExpiredSupportTokens(Context $context): void
    {
        $now = DateTimeImmutable::createFromInterface($this->clock->now())->setTimezone(new DateTimeZone('UTC'));
        /** @var list<string> $expiredTokenIds */
        $expiredTokenIds = $this->entityManager->findIdsBy(
            PickwareGraphqlApiTokenDefinition::class,
            (new Criteria())->addFilter(new RangeFilter(
                'supportAccessValidUntil',
                [RangeFilter::LTE => $now->format(Defaults::STORAGE_DATE_TIME_FORMAT)],
            )),
            $context,
        );
        foreach ($expiredTokenIds as $expiredTokenId) {
            $this->tokenManagementService->delete($expiredTokenId, $context);
        }
    }

    private function findUnexpiredSupportToken(Context $context): ?PickwareGraphqlApiTokenEntity
    {
        $source = $context->getSource();
        if (!$source instanceof AdminApiSource || $source->getIntegrationId() === null) {
            return null;
        }

        /** @var PickwareGraphqlApiTokenEntity|null $token */
        $token = $this->entityManager->findOneBy(
            PickwareGraphqlApiTokenDefinition::class,
            ['integrationId' => $source->getIntegrationId()],
            $context,
        );
        if ($token === null || !$token->isActive()) {
            return null;
        }

        $validUntil = $token->getSupportAccessValidUntil();
        if ($validUntil === null || $validUntil <= $this->clock->now()) {
            return null;
        }

        return $token;
    }

    /**
     * @return list<ScopeAssignmentInput>
     */
    private function resolveAssignments(AccessLevel $accessLevel, Context $context): array
    {
        // Sync first: on a shop that has never served a GraphQL request the persisted catalog can still be empty or
        // stale, and a support token is meant to cover every scope the installed plugins register.
        $this->accessScopeRegistrySync->syncIfStale($context);

        $scopes = $this->entityManager->findBy(
            PickwareGraphqlAccessScopeDefinition::class,
            ['deprecated' => false],
            $context,
        );

        $assignments = [];
        /** @var PickwareGraphqlAccessScopeEntity $scope */
        foreach ($scopes as $scope) {
            $assignments[] = new ScopeAssignmentInput($scope->getId(), $accessLevel);
        }
        if ($assignments === []) {
            throw SupportAccessException::emptyAccessScopeCatalog();
        }

        return $assignments;
    }
}
