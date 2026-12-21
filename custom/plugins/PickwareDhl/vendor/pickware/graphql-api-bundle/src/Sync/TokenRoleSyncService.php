<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\Sync;

use LogicException;
use Pickware\DalBundle\EntityManager;
use Pickware\GraphqlApiBundle\ApiToken\Model\PickwareGraphqlApiTokenDefinition;
use Pickware\GraphqlApiBundle\ApiToken\Model\PickwareGraphqlApiTokenEntity;
use Pickware\GraphqlApiBundle\ApiTokenAccessScope\Model\PickwareGraphqlApiTokenAccessScopeEntity;
use Pickware\LockingBundle\Lock\LockHandler;
use Pickware\LockingBundle\Lock\StaticLockIdProvider;
use Shopware\Core\Framework\Api\Acl\Role\AclRoleDefinition;
use Shopware\Core\Framework\Api\Acl\Role\AclRoleEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\Integration\Aggregate\IntegrationRole\IntegrationRoleDefinition;

/**
 * Brings the dedicated Shopware {@see AclRoleEntity} of one Pickware
 * GraphQL API token into agreement with the token's persisted
 * scope assignments.
 *
 * Contract:
 *  - one dedicated role per token, named by the static convention
 *    `pickware-graphql-token-{tokenId}` so the role is identifiable
 *    independently of the token row;
 *  - the role's `privileges` JSON is replaced — not merged — with the
 *    full computed set, intentionally overwriting any manual edits;
 *  - missing roles are created and linked to the token's wrapped
 *    Shopware Integration via the `integration_role` join table;
 *  - serialised per token via a named lock from
 *    `pickware/locking-bundle` so concurrent UI saves cannot diverge
 *    the role from the assignments.
 *
 * The orchestrator is split from the pure
 * {@see TokenPrivilegeCalculator} so the privilege algorithm can be
 * unit-tested without DAL or locking infrastructure.
 */
final class TokenRoleSyncService
{
    public const LOCK_ID_PREFIX = 'pickware-graphql-token-role-sync-';
    public const ROLE_NAME_PREFIX = 'pickware-graphql-token-';

    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly TokenPrivilegeCalculator $privilegeCalculator,
        private readonly LockHandler $lockHandler,
    ) {}

    public function sync(string $tokenId, Context $context): void
    {
        // Lock-free fast path: the sync runs on every GraphQL request, and the role almost always already matches.
        // Drift is detected without the lock; the slow path re-checks under the lock before writing, so a stale
        // fast-path read can at worst trigger one redundant (idempotent) reconciliation.
        if ($this->dedicatedRoleIsInSync($tokenId, $context)) {
            return;
        }

        $this->lockHandler->lockPessimistically(
            new StaticLockIdProvider(self::LOCK_ID_PREFIX . $tokenId),
            function() use ($tokenId, $context): void {
                // ACL role writes are blocked outside the SYSTEM scope by Shopware's `WriteCommandValidator`. The
                // dedicated role is an internal artefact of the bundle, not user-managed data, so we elevate the
                // scope here regardless of the caller's context (admin UI calls arrive in user scope).
                $context->scope(Context::SYSTEM_SCOPE, function(Context $context) use ($tokenId): void {
                    $token = $this->loadTokenWithAssignments($tokenId, $context);
                    $expectedPrivileges = $this->privilegeCalculator->calculate(
                        $this->mapAssignmentsToDtos($token->getAccessScopeAssignments() ?? []),
                    );

                    $role = $this->findOrCreateDedicatedRole($token, $expectedPrivileges, $context);

                    if ($role->getPrivileges() === $expectedPrivileges) {
                        return;
                    }

                    $this->entityManager->update(
                        AclRoleDefinition::class,
                        [
                            [
                                'id' => $role->getId(),
                                'privileges' => $expectedPrivileges,
                            ],
                        ],
                        $context,
                    );
                });
            },
        );
    }

    private function dedicatedRoleIsInSync(string $tokenId, Context $context): bool
    {
        $token = $this->loadTokenWithAssignments($tokenId, $context);
        $expectedPrivileges = $this->privilegeCalculator->calculate(
            $this->mapAssignmentsToDtos($token->getAccessScopeAssignments() ?? []),
        );
        $role = $this->findDedicatedRole($token);

        return $role !== null && $role->getPrivileges() === $expectedPrivileges;
    }

    private function loadTokenWithAssignments(string $tokenId, Context $context): PickwareGraphqlApiTokenEntity
    {
        /** @var PickwareGraphqlApiTokenEntity $token */
        $token = $this->entityManager->getByPrimaryKey(
            PickwareGraphqlApiTokenDefinition::class,
            $tokenId,
            $context,
            [
                'integration.aclRoles',
                'accessScopeAssignments.accessScope',
            ],
        );

        return $token;
    }

    private function findDedicatedRole(PickwareGraphqlApiTokenEntity $token): ?AclRoleEntity
    {
        $expectedRoleName = self::ROLE_NAME_PREFIX . $token->getId();
        $aclRoles = $token->getIntegration()?->getAclRoles();

        if ($aclRoles !== null) {
            foreach ($aclRoles as $candidate) {
                if ($candidate->getName() === $expectedRoleName) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    /**
     * @param list<string> $expectedPrivileges
     */
    private function findOrCreateDedicatedRole(
        PickwareGraphqlApiTokenEntity $token,
        array $expectedPrivileges,
        Context $context,
    ): AclRoleEntity {
        $existingRole = $this->findDedicatedRole($token);
        if ($existingRole !== null) {
            return $existingRole;
        }

        $roleId = Uuid::randomHex();
        $this->entityManager->create(
            AclRoleDefinition::class,
            [
                [
                    'id' => $roleId,
                    'name' => self::ROLE_NAME_PREFIX . $token->getId(),
                    'description' => sprintf(
                        'Auto-managed by the Pickware GraphQL API bundle. Reflects the access-scope assignments of token "%s". Manual edits will be overwritten on the next role-sync.',
                        $token->getName(),
                    ),
                    'privileges' => $expectedPrivileges,
                ],
            ],
            $context,
        );
        $this->entityManager->create(
            IntegrationRoleDefinition::class,
            [
                [
                    'integrationId' => $token->getIntegrationId(),
                    'aclRoleId' => $roleId,
                ],
            ],
            $context,
        );

        /** @var AclRoleEntity $created */
        $created = $this->entityManager->getByPrimaryKey(AclRoleDefinition::class, $roleId, $context);

        return $created;
    }

    /**
     * @param iterable<PickwareGraphqlApiTokenAccessScopeEntity> $assignments
     * @return list<TokenScopeAssignment>
     */
    private function mapAssignmentsToDtos(iterable $assignments): array
    {
        $dtos = [];
        foreach ($assignments as $assignment) {
            $scope = $assignment->getAccessScope();
            if ($scope === null) {
                // The DAL contract guarantees the association is loaded
                // before we get here — fail loudly so a missing eager-load
                // is visible at the role-sync entry point rather than as
                // an empty privilege list.
                throw new LogicException(sprintf(
                    'Token assignment %s has no loaded accessScope; the role-sync caller must request the association.',
                    $assignment->getId(),
                ));
            }

            $dtos[] = new TokenScopeAssignment(
                accessLevel: $assignment->getAccessLevel(),
                readPrivileges: $scope->getReadAclPrivileges(),
                writePrivileges: $scope->getWriteAclPrivileges(),
            );
        }

        return $dtos;
    }
}
