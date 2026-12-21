<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\ApiToken;

use Pickware\DalBundle\EntityManager;
use Pickware\GraphqlApiBundle\AccessScope\AccessScopeAvailability;
use Pickware\GraphqlApiBundle\AccessScope\Model\PickwareGraphqlAccessScopeCollection;
use Pickware\GraphqlApiBundle\AccessScope\Model\PickwareGraphqlAccessScopeDefinition;
use Pickware\GraphqlApiBundle\AccessScope\Model\PickwareGraphqlAccessScopeEntity;
use Pickware\GraphqlApiBundle\ApiToken\Model\PickwareGraphqlApiTokenDefinition;
use Pickware\GraphqlApiBundle\ApiToken\Model\PickwareGraphqlApiTokenEntity;
use Pickware\GraphqlApiBundle\ApiTokenAccessScope\Model\PickwareGraphqlApiTokenAccessScopeDefinition;
use Pickware\GraphqlApiBundle\SupportAccess\SupportGrant;
use Pickware\GraphqlApiBundle\Sync\TokenRoleSyncService;
use Pickware\GraphqlBundle\AccessScope\AccessLevel;
use Shopware\Core\Framework\Api\Acl\Role\AclRoleDefinition;
use Shopware\Core\Framework\Api\Acl\Role\AclRoleEntity;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Api\Util\AccessKeyHelper;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\Integration\IntegrationDefinition;
use Shopware\Core\System\Integration\IntegrationEntity;

/**
 * Owns the full lifecycle of a Pickware GraphQL API token:
 * create, rename, change assignments, deactivate / activate, delete and
 * rotate. Each mutating method is wrapped in a DBAL transaction so the
 * Shopware Integration row, the persisted token row and the assignment
 * rows stay consistent on failure. The dedicated ACL role is reconciled
 * outside the transaction by {@see TokenRoleSyncService} so its own
 * pessimistic lock cannot deadlock with the surrounding transaction.
 *
 * The access key / secret are returned exactly once — on create() and
 * rotate() — through {@see TokenCredentials}; the bundle does not
 * persist the secret in clear text (only the Shopware Integration row
 * stores its hash).
 */
final class TokenManagementService
{
    private const NAME_MAX_LENGTH = 255;

    // Argument expected by `AccessKeyHelper::generateAccessKey()` for integration credentials.
    private const INTEGRATION_WRITE_PROTECTION = 'integration';

    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly TokenRoleSyncService $tokenRoleSyncService,
        private readonly AccessScopeAvailability $accessScopeAvailability,
    ) {}

    /**
     * @param list<ScopeAssignmentInput> $assignments
     */
    public function create(string $name, array $assignments, Context $context): TokenCredentials
    {
        return $this->createToken(
            $name,
            $this->validateAssignmentsForCreate($assignments, $context),
            null,
            $context,
        );
    }

    /**
     * Assignments are not validated against the scope catalog here: the support-access flow resolves them from it
     * while redeeming a Pickware-signed grant.
     *
     * @param list<ScopeAssignmentInput> $assignments
     */
    public function createSupportToken(
        string $name,
        array $assignments,
        SupportGrant $grant,
        Context $context,
    ): TokenCredentials {
        return $this->createToken($name, $assignments, $grant, $context);
    }

    /**
     * @param list<ScopeAssignmentInput> $assignments
     */
    private function createToken(
        string $name,
        array $assignments,
        ?SupportGrant $supportGrant,
        Context $context,
    ): TokenCredentials {
        $normalizedName = $this->normalizeName($name);
        $accessKey = AccessKeyHelper::generateAccessKey(self::INTEGRATION_WRITE_PROTECTION);
        $secretAccessKey = AccessKeyHelper::generateSecretAccessKey();
        $tokenId = Uuid::randomHex();
        $integrationId = Uuid::randomHex();

        $this->entityManager->runInTransactionWithRetry(function() use (
            $tokenId,
            $integrationId,
            $normalizedName,
            $accessKey,
            $secretAccessKey,
            $assignments,
            $supportGrant,
            $context,
        ): void {
            $this->entityManager->create(
                IntegrationDefinition::class,
                [
                    [
                        'id' => $integrationId,
                        'label' => $normalizedName,
                        'accessKey' => $accessKey,
                        'secretAccessKey' => $secretAccessKey,
                    ],
                ],
                $context,
            );

            $this->entityManager->create(
                PickwareGraphqlApiTokenDefinition::class,
                [
                    [
                        'id' => $tokenId,
                        'name' => $normalizedName,
                        'integrationId' => $integrationId,
                        'active' => true,
                        'createdById' => $this->extractCreatedById($context),
                        'supportGrantId' => $supportGrant?->getId(),
                        'supportAccessValidUntil' => $supportGrant?->getExpiresAt(),
                        'supportAccessWriteGranted' => $supportGrant?->getAccessLevel() === AccessLevel::Write,
                    ],
                ],
                $context,
            );

            $this->writeAssignments($tokenId, $assignments, $context);
        });

        $this->tokenRoleSyncService->sync($tokenId, $context);

        return new TokenCredentials($tokenId, $accessKey, $secretAccessKey);
    }

    /**
     * Atomic combined update for the admin PATCH endpoint: applies any
     * non-null subset of name / assignments / active in one DAL transaction
     * so a failure midway through cannot leave the token in a partially
     * updated state. The role-sync runs once at the end if anything that
     * affects ACL privileges (assignments, activation) was touched.
     *
     * Deactivation drops the dedicated ACL role and parks the integration's
     * access key on the token, so the credentials no longer authenticate;
     * activation restores the access key and recreates the role from the
     * persisted assignments via the role-sync.
     *
     * @param list<ScopeAssignmentInput>|null $assignments
     */
    public function update(
        string $tokenId,
        ?string $name,
        ?array $assignments,
        ?bool $active,
        Context $context,
    ): void {
        if ($name === null && $assignments === null && $active === null) {
            return;
        }

        $token = $this->loadToken($tokenId, $context);
        $normalizedName = $name === null ? null : $this->normalizeName($name);
        $validatedAssignments = $assignments === null ? null : $this->validateAssignmentsForUpdate($assignments, $token, $context);

        $this->entityManager->runInTransactionWithRetry(function() use (
            $tokenId,
            $normalizedName,
            $validatedAssignments,
            $active,
            $context,
        ): void {
            $token = $this->lockAndLoadToken($tokenId, $context);
            if ($normalizedName !== null) {
                $this->entityManager->update(
                    PickwareGraphqlApiTokenDefinition::class,
                    [
                        [
                            'id' => $tokenId,
                            'name' => $normalizedName,
                        ],
                    ],
                    $context,
                );
                $this->entityManager->update(
                    IntegrationDefinition::class,
                    [
                        [
                            'id' => $token->getIntegrationId(),
                            'label' => $normalizedName,
                        ],
                    ],
                    $context,
                );
            }

            if ($validatedAssignments !== null) {
                $existingIds = [];
                foreach ($token->getAccessScopeAssignments() ?? [] as $assignment) {
                    $existingIds[] = ['id' => $assignment->getId()];
                }
                if ($existingIds !== []) {
                    $this->entityManager->delete(
                        PickwareGraphqlApiTokenAccessScopeDefinition::class,
                        $existingIds,
                        $context,
                    );
                }
                $this->writeAssignments($tokenId, $validatedAssignments, $context);
            }

            if ($active === false && $token->isActive()) {
                $this->deleteDedicatedRole($token, $context);
                /** @var IntegrationEntity $integration */
                $integration = $this->entityManager->getByPrimaryKey(
                    IntegrationDefinition::class,
                    $token->getIntegrationId(),
                    $context,
                );
                $this->entityManager->update(
                    PickwareGraphqlApiTokenDefinition::class,
                    [
                        [
                            'id' => $tokenId,
                            'active' => false,
                            'deactivatedAccessKey' => $integration->getAccessKey(),
                        ],
                    ],
                    $context,
                );
                $this->setIntegrationAccessKey(
                    $token->getIntegrationId(),
                    AccessKeyHelper::generateAccessKey(self::INTEGRATION_WRITE_PROTECTION),
                    $context,
                );
            } elseif ($active === true && !$token->isActive()) {
                $this->entityManager->update(
                    PickwareGraphqlApiTokenDefinition::class,
                    [
                        [
                            'id' => $tokenId,
                            'active' => true,
                            'deactivatedAccessKey' => null,
                        ],
                    ],
                    $context,
                );
                if ($token->getDeactivatedAccessKey() !== null) {
                    $this->setIntegrationAccessKey(
                        $token->getIntegrationId(),
                        $token->getDeactivatedAccessKey(),
                        $context,
                    );
                }
            }
        });

        if ($validatedAssignments !== null || $active === true) {
            $this->tokenRoleSyncService->sync($tokenId, $context);
        }
    }

    public function delete(string $tokenId, Context $context): void
    {
        $token = $this->loadToken($tokenId, $context);

        $this->entityManager->runInTransactionWithRetry(function() use ($token, $context): void {
            // Delete the GraphQL token, the backing Integration and the
            // dedicated role. The token row has no DB-level FK to the
            // Integration, so the order is flexible; deleting assignments
            // happens through the ON DELETE CASCADE of the token row.
            $this->deleteDedicatedRole($token, $context);
            $this->entityManager->delete(
                PickwareGraphqlApiTokenDefinition::class,
                [['id' => $token->getId()]],
                $context,
            );
            $this->entityManager->delete(
                IntegrationDefinition::class,
                [['id' => $token->getIntegrationId()]],
                $context,
            );
        });
    }

    public function rotate(string $tokenId, Context $context): TokenCredentials
    {
        $token = $this->loadToken($tokenId, $context);

        $newIntegrationId = Uuid::randomHex();
        $accessKey = AccessKeyHelper::generateAccessKey(self::INTEGRATION_WRITE_PROTECTION);
        $secretAccessKey = AccessKeyHelper::generateSecretAccessKey();

        $this->entityManager->runInTransactionWithRetry(function() use (
            $tokenId,
            &$token,
            $newIntegrationId,
            $accessKey,
            $secretAccessKey,
            $context,
        ): void {
            $token = $this->lockAndLoadToken($tokenId, $context);
            $oldIntegrationId = $token->getIntegrationId();

            // The dedicated role is linked through the old Integration's
            // integration_role row; drop it so the new Integration starts
            // clean before role-sync recreates it.
            $this->deleteDedicatedRole($token, $context);

            // A deactivated token gets its new credentials parked like the old ones, so they only work once it is
            // activated again.
            $integrationAccessKey = $accessKey;
            if (!$token->isActive()) {
                $integrationAccessKey = AccessKeyHelper::generateAccessKey(self::INTEGRATION_WRITE_PROTECTION);
            }
            $this->entityManager->create(
                IntegrationDefinition::class,
                [
                    [
                        'id' => $newIntegrationId,
                        'label' => $token->getName(),
                        'accessKey' => $integrationAccessKey,
                        'secretAccessKey' => $secretAccessKey,
                    ],
                ],
                $context,
            );

            // Repoint the token at the new Integration before deleting the
            // old one so the token's `integration_id` is never dangling
            // between the two writes.
            $this->entityManager->update(
                PickwareGraphqlApiTokenDefinition::class,
                [
                    [
                        'id' => $tokenId,
                        'integrationId' => $newIntegrationId,
                        'deactivatedAccessKey' => $token->isActive() ? null : $accessKey,
                    ],
                ],
                $context,
            );
            $this->entityManager->delete(
                IntegrationDefinition::class,
                [['id' => $oldIntegrationId]],
                $context,
            );
        });

        // Only sync the role for active tokens; deactivated tokens stay
        // role-less by design (see deactivate()).
        if ($token->isActive()) {
            $this->tokenRoleSyncService->sync($tokenId, $context);
        }

        return new TokenCredentials($tokenId, $accessKey, $secretAccessKey);
    }

    /**
     * @param list<ScopeAssignmentInput> $assignments
     */
    private function writeAssignments(string $tokenId, array $assignments, Context $context): void
    {
        $payload = [];
        foreach ($assignments as $assignment) {
            $payload[] = [
                'id' => Uuid::randomHex(),
                'tokenId' => $tokenId,
                'accessScopeId' => $assignment->accessScopeId,
                'accessLevel' => $assignment->accessLevel,
            ];
        }

        $this->entityManager->create(
            PickwareGraphqlApiTokenAccessScopeDefinition::class,
            $payload,
            $context,
        );
    }

    /**
     * The access key is an internal artefact of deactivation, so like the dedicated role it is written regardless of
     * the caller's privileges on integrations.
     */
    private function setIntegrationAccessKey(string $integrationId, string $accessKey, Context $context): void
    {
        $context->scope(Context::SYSTEM_SCOPE, function(Context $context) use ($integrationId, $accessKey): void {
            $this->entityManager->update(
                IntegrationDefinition::class,
                [
                    [
                        'id' => $integrationId,
                        'accessKey' => $accessKey,
                    ],
                ],
                $context,
            );
        });
    }

    private function deleteDedicatedRole(PickwareGraphqlApiTokenEntity $token, Context $context): void
    {
        $role = $this->entityManager->findOneBy(
            AclRoleDefinition::class,
            (new Criteria())->addFilter(new EqualsFilter(
                'name',
                TokenRoleSyncService::ROLE_NAME_PREFIX . $token->getId(),
            )),
            $context,
        );
        if (!$role instanceof AclRoleEntity) {
            return;
        }

        // ACL role writes require SYSTEM scope, see TokenRoleSyncService::sync(). The dedicated role is an internal
        // artefact of this bundle, so we elevate the scope regardless of the caller's context.
        $context->scope(Context::SYSTEM_SCOPE, function(Context $context) use ($role): void {
            // The integration_role join row is removed automatically by the
            // FK cascade on acl_role.
            $this->entityManager->delete(
                AclRoleDefinition::class,
                [['id' => $role->getId()]],
                $context,
            );
        });
    }

    private function loadToken(string $tokenId, Context $context): PickwareGraphqlApiTokenEntity
    {
        /** @var PickwareGraphqlApiTokenEntity $token */
        $token = $this->entityManager->getByPrimaryKey(
            PickwareGraphqlApiTokenDefinition::class,
            $tokenId,
            $context,
            ['accessScopeAssignments.accessScope'],
        );

        return $token;
    }

    // Deactivation and rotation decide from the token's active state which access key its integration gets, so a
    // concurrent call must not decide from a state read before the other one committed.
    private function lockAndLoadToken(string $tokenId, Context $context): PickwareGraphqlApiTokenEntity
    {
        $this->entityManager->lockPessimistically(
            PickwareGraphqlApiTokenDefinition::class,
            ['id' => $tokenId],
            $context,
        );

        return $this->loadToken($tokenId, $context);
    }

    private function normalizeName(string $name): string
    {
        $trimmed = trim($name);
        if ($trimmed === '') {
            throw new InvalidTokenInputException('Token name must not be empty.');
        }
        if (mb_strlen($trimmed) > self::NAME_MAX_LENGTH) {
            throw new InvalidTokenInputException(sprintf(
                'Token name must be at most %d characters.',
                self::NAME_MAX_LENGTH,
            ));
        }

        return $trimmed;
    }

    /**
     * Returns the user id of the admin who triggered the request, or
     * null when the create call is happening through a non-admin source
     * (e.g. system context in tests / scripted setup).
     */
    private function extractCreatedById(Context $context): ?string
    {
        $source = $context->getSource();
        if (!$source instanceof AdminApiSource) {
            return null;
        }

        return $source->getUserId();
    }

    /**
     * @param list<ScopeAssignmentInput> $assignments
     * @return list<ScopeAssignmentInput>
     */
    private function validateAssignmentsForCreate(array $assignments, Context $context): array
    {
        $assignments = $this->dedupeAndAssertNonEmpty($assignments);
        $scopes = $this->loadAccessScopes($assignments, $context);

        foreach ($assignments as $assignment) {
            $scope = $this->resolveScopeOrThrow($scopes, $assignment->accessScopeId);
            if ($scope->isDeprecated()) {
                throw new InvalidTokenInputException(sprintf(
                    'Access scope "%s" is deprecated and cannot be assigned to a new token.',
                    $scope->getTechnicalName(),
                ));
            }
            $this->assertAvailable($scope);
        }

        return $assignments;
    }

    /**
     * Update path: existing deprecated assignments may
     * be kept as-is or removed, but the client cannot newly add a
     * deprecated scope nor change its level. Comparison is by
     * `accessScopeId`; the access level on a previously assigned
     * deprecated scope must stay identical.
     *
     * @param list<ScopeAssignmentInput> $assignments
     * @return list<ScopeAssignmentInput>
     */
    private function validateAssignmentsForUpdate(
        array $assignments,
        PickwareGraphqlApiTokenEntity $token,
        Context $context,
    ): array {
        $assignments = $this->dedupeAndAssertNonEmpty($assignments);

        $existingByScopeId = [];
        foreach ($token->getAccessScopeAssignments() ?? [] as $existing) {
            $existingByScopeId[$existing->getAccessScopeId()] = $existing;
        }

        $scopes = $this->loadAccessScopes($assignments, $context);

        foreach ($assignments as $assignment) {
            $scope = $this->resolveScopeOrThrow($scopes, $assignment->accessScopeId);
            $existing = $existingByScopeId[$assignment->accessScopeId] ?? null;
            if ($existing === null) {
                $this->assertAvailable($scope);
            }

            if (!$scope->isDeprecated()) {
                continue;
            }

            if ($existing === null) {
                throw new InvalidTokenInputException(sprintf(
                    'Access scope "%s" is deprecated and cannot be newly assigned.',
                    $scope->getTechnicalName(),
                ));
            }
            if ($existing->getAccessLevel() !== $assignment->accessLevel) {
                throw new InvalidTokenInputException(sprintf(
                    'Deprecated access scope "%s" can only be kept at its current level "%s" or removed.',
                    $scope->getTechnicalName(),
                    $existing->getAccessLevel()->value,
                ));
            }
        }

        return $assignments;
    }

    /**
     * @param list<ScopeAssignmentInput> $assignments
     * @return list<ScopeAssignmentInput>
     */
    private function dedupeAndAssertNonEmpty(array $assignments): array
    {
        if ($assignments === []) {
            throw new InvalidTokenInputException('A token must have at least one access-scope assignment.');
        }

        $byScopeId = [];
        foreach ($assignments as $assignment) {
            if (
                isset($byScopeId[$assignment->accessScopeId])
                && $byScopeId[$assignment->accessScopeId]->accessLevel !== $assignment->accessLevel
            ) {
                throw new InvalidTokenInputException(sprintf(
                    'Conflicting assignments for access scope id "%s".',
                    $assignment->accessScopeId,
                ));
            }
            $byScopeId[$assignment->accessScopeId] = $assignment;
        }

        return array_values($byScopeId);
    }

    private function assertAvailable(PickwareGraphqlAccessScopeEntity $scope): void
    {
        if (!$this->accessScopeAvailability->isAvailable($scope->getTechnicalName())) {
            throw new InvalidTokenInputException(sprintf('Unknown access scope id "%s".', $scope->getId()));
        }
    }

    private function resolveScopeOrThrow(
        PickwareGraphqlAccessScopeCollection $scopes,
        string $scopeId,
    ): PickwareGraphqlAccessScopeEntity {
        $scope = $scopes->get($scopeId);
        if (!$scope instanceof PickwareGraphqlAccessScopeEntity) {
            throw new InvalidTokenInputException(sprintf('Unknown access scope id "%s".', $scopeId));
        }

        return $scope;
    }

    /**
     * Returns the {@see PickwareGraphqlAccessScopeEntity} rows referenced by the given assignments. The DAL
     * collection is already keyed by primary id, so callers look up via <code>$collection->get($id)</code>.
     *
     * @param list<ScopeAssignmentInput> $assignments
     */
    private function loadAccessScopes(array $assignments, Context $context): PickwareGraphqlAccessScopeCollection
    {
        if ($assignments === []) {
            return new PickwareGraphqlAccessScopeCollection();
        }

        $scopeIds = array_values(array_unique(
            array_map(static fn(ScopeAssignmentInput $a): string => $a->accessScopeId, $assignments),
        ));

        /** @var PickwareGraphqlAccessScopeCollection $scopes */
        $scopes = $this->entityManager->findBy(
            PickwareGraphqlAccessScopeDefinition::class,
            new Criteria($scopeIds),
            $context,
        );

        return $scopes;
    }
}
