<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\Controller;

use Pickware\DalBundle\EntityManager;
use Pickware\DalBundle\EntityManagerException;
use Pickware\GraphqlApiBundle\AccessScope\AccessScopeAvailability;
use Pickware\GraphqlApiBundle\AccessScope\Model\PickwareGraphqlAccessScopeDefinition;
use Pickware\GraphqlApiBundle\ApiToken\InvalidTokenInputException;
use Pickware\GraphqlApiBundle\ApiToken\Model\PickwareGraphqlApiTokenDefinition;
use Pickware\GraphqlApiBundle\ApiToken\Model\PickwareGraphqlApiTokenEntity;
use Pickware\GraphqlApiBundle\ApiToken\ScopeAssignmentInput;
use Pickware\GraphqlApiBundle\ApiToken\TokenCredentials;
use Pickware\GraphqlApiBundle\ApiToken\TokenManagementService;
use Pickware\GraphqlApiBundle\SupportAccess\SupportAccessException;
use Pickware\GraphqlApiBundle\SupportAccess\SupportAccessService;
use Pickware\GraphqlApiBundle\Sync\AccessScopeRegistrySyncService;
use Pickware\GraphqlApiBundle\Version\SupportedGraphQlApiVersion;
use Pickware\GraphqlBundle\AccessScope\AccessLevel;
use Pickware\ValidationBundle\Annotation\JsonParameter;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\Framework\Validation\Constraint\Uuid;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\Choice;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Regex;

/**
 * Admin-API surface for the Pickware GraphQL token management UI.
 * The controller exposes plain JSON endpoints under
 * `/api/_action/graphql-token/...`; mutating endpoints
 * delegate to {@see TokenManagementService} so transactional and
 * role-sync semantics stay in one place.
 *
 * Validation failures from {@see InvalidTokenInputException} surface
 * as HTTP 400 with a JSON body the Administration UI can render
 * inline; everything else propagates as a normal 500.
 */
#[AsController]
#[Route(defaults: ['_routeScope' => ['api']])]
final class TokenAdminController
{
    public const ROUTE_PREFIX = '/api/_action/graphql-token';
    private const NAME_MAX_LENGTH = 255;
    private const NAME_REASON = 'The token name is the operator\'s own label for the token, so any text is a valid name. It is '
        . 'only written through the DAL, which binds it as a statement parameter, and shown in the Administration through '
        . 'Vue text interpolation, which escapes it; token-admin-request-validation.test.js proves a script tag comes back '
        . 'as the stored text.';
    private const COMPACT_JWS_PATTERN = '/^[A-Za-z0-9_-]+\\.[A-Za-z0-9_-]+\\.[A-Za-z0-9_-]+$/D';

    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly TokenManagementService $tokenManagementService,
        private readonly AccessScopeRegistrySyncService $accessScopeRegistrySync,
        private readonly AccessScopeAvailability $accessScopeAvailability,
        private readonly SupportAccessService $supportAccessService,
    ) {}

    #[Route(
        path: self::ROUTE_PREFIX,
        methods: ['GET'],
        defaults: ['auth_required' => true],
    )]
    public function list(Context $context): JsonResponse
    {
        $criteria = (new Criteria())->addSorting(new FieldSorting('createdAt', FieldSorting::DESCENDING));
        $criteria->addFilter(new EqualsFilter('supportGrantId', null));
        $criteria->addAssociation('createdBy');
        $tokens = $this->entityManager->findBy(
            PickwareGraphqlApiTokenDefinition::class,
            $criteria,
            $context,
        );

        $payload = [];
        foreach ($tokens as $token) {
            $payload[] = $this->summarizeToken($token);
        }

        return new JsonResponse(['data' => $payload]);
    }

    #[Route(
        path: self::ROUTE_PREFIX . '/scopes',
        methods: ['GET'],
        defaults: ['auth_required' => true],
    )]
    public function listScopes(Context $context): JsonResponse
    {
        // Reconcile the persisted scope catalog with the in-process registry
        // before listing so newly registered scopes from plugin
        // install/update show up on the very first admin call rather than
        // only after the first GraphQL request.
        $this->accessScopeRegistrySync->syncIfStale($context);

        $criteria = (new Criteria())->addSorting(new FieldSorting('technicalName'));
        $scopes = $this->entityManager->findBy(
            PickwareGraphqlAccessScopeDefinition::class,
            $criteria,
            $context,
        );

        $payload = [];
        foreach ($scopes as $scope) {
            if (!$this->accessScopeAvailability->isAvailable($scope->getTechnicalName())) {
                continue;
            }
            $payload[] = [
                'id' => $scope->getId(),
                'technicalName' => $scope->getTechnicalName(),
                'deprecated' => $scope->isDeprecated(),
                'replacementTechnicalName' => $scope->getReplacementTechnicalName(),
            ];
        }

        return new JsonResponse(['data' => $payload]);
    }

    // The unversioned on-premises endpoint serves this cut; the Administration must not guess it.
    #[Route(
        path: self::ROUTE_PREFIX . '/served-api-version',
        methods: ['GET'],
        defaults: ['auth_required' => true],
    )]
    public function servedApiVersion(): JsonResponse
    {
        $version = SupportedGraphQlApiVersion::newestCut();

        return new JsonResponse([
            'data' => [
                'version' => $version->value,
                'isUnstable' => $version->toGraphQlApiVersion()->isUnstable(),
            ],
        ]);
    }

    #[Route(
        path: self::ROUTE_PREFIX . '/{tokenId}',
        methods: ['GET'],
        defaults: ['auth_required' => true],
        requirements: ['tokenId' => '[0-9a-f]{32}'],
    )]
    public function get(string $tokenId, Context $context): JsonResponse
    {
        $token = $this->entityManager->getByPrimaryKey(
            PickwareGraphqlApiTokenDefinition::class,
            $tokenId,
            $context,
            [
                'accessScopeAssignments.accessScope',
                'createdBy',
            ],
        );
        if ($token->getSupportGrantId() !== null) {
            throw EntityManagerException::entityWithPrimaryKeyNotFound(
                PickwareGraphqlApiTokenDefinition::class,
                $tokenId,
            );
        }

        return new JsonResponse(['data' => $this->detailToken($token)]);
    }

    /**
     * @param list<array{accessScopeId: string, accessLevel: string}> $assignments
     */
    #[Route(
        path: self::ROUTE_PREFIX,
        methods: ['POST'],
        defaults: ['auth_required' => true],
    )]
    public function create(
        #[JsonParameter(validations: [new Length(max: self::NAME_MAX_LENGTH)], unconstrainedBecause: self::NAME_REASON)]
        string $name,
        #[JsonParameter(validations: [
            new All([
                new NotNull(),
                new Collection([
                    'accessScopeId' => [
                        new NotBlank(),
                        new Uuid(),
                    ],
                    'accessLevel' => [
                        new NotNull(),
                        new Choice([
                            AccessLevel::Read->value,
                            AccessLevel::Write->value,
                        ]),
                    ],
                ]),
            ]),
        ])]
        array $assignments,
        Context $context,
    ): JsonResponse {
        return $this->handleInputErrors(function() use ($name, $assignments, $context): JsonResponse {
            $credentials = $this->tokenManagementService->create(
                $name,
                $this->parseAssignments($assignments),
                $context,
            );

            return new JsonResponse(
                ['data' => $this->credentialsPayload($credentials)],
                JsonResponse::HTTP_CREATED,
            );
        });
    }

    /**
     * Null on a field means "do not change"; the management service
     * skips fields it receives as null. There is no way to clear
     * `name` because it is required at the storage layer; the UI keeps
     * the field always populated.
     *
     * @param list<array{accessScopeId: string, accessLevel: string}>|null $assignments
     */
    #[Route(
        path: self::ROUTE_PREFIX . '/{tokenId}',
        methods: ['PATCH'],
        defaults: ['auth_required' => true],
        requirements: ['tokenId' => '[0-9a-f]{32}'],
    )]
    public function update(
        string $tokenId,
        #[JsonParameter(validations: [new Length(max: self::NAME_MAX_LENGTH)], unconstrainedBecause: self::NAME_REASON)]
        ?string $name,
        #[JsonParameter(validations: [
            new All([
                new NotNull(),
                new Collection([
                    'accessScopeId' => [
                        new NotBlank(),
                        new Uuid(),
                    ],
                    'accessLevel' => [
                        new NotNull(),
                        new Choice([
                            AccessLevel::Read->value,
                            AccessLevel::Write->value,
                        ]),
                    ],
                ]),
            ]),
        ])]
        ?array $assignments,
        #[JsonParameter] ?bool $active,
        Context $context,
    ): JsonResponse {
        return $this->handleInputErrors(function() use ($tokenId, $name, $assignments, $active, $context): JsonResponse {
            $this->tokenManagementService->update(
                $tokenId,
                $name,
                $assignments === null ? null : $this->parseAssignments($assignments),
                $active,
                $context,
            );

            return new JsonResponse(null, JsonResponse::HTTP_NO_CONTENT);
        });
    }

    /**
     * Mints the self-expiring token Pickware support uses on shops whose license does not include the GraphQL API.
     * Everything that makes this privileged — its access level included — sits in the grant only Pickware can issue.
     */
    #[Route(
        path: self::ROUTE_PREFIX . '/support-access',
        methods: ['POST'],
        defaults: ['auth_required' => true],
    )]
    public function redeemSupportGrant(
        #[JsonParameter(validations: [new Length(max: 8192), new Regex(self::COMPACT_JWS_PATTERN)])]
        string $grant,
        Context $context,
    ): JsonResponse {
        return $this->handleInputErrors(function() use ($grant, $context): JsonResponse {
            $credentials = $this->supportAccessService->redeemGrant($grant, $context);
            $token = $this->entityManager->getByPrimaryKey(
                PickwareGraphqlApiTokenDefinition::class,
                $credentials->tokenId,
                $context,
                [
                    'accessScopeAssignments.accessScope',
                    'createdBy',
                ],
            );

            return new JsonResponse(
                [
                    'data' => [
                        'credentials' => $this->credentialsPayload($credentials),
                        'token' => $this->detailToken($token),
                    ],
                ],
                JsonResponse::HTTP_CREATED,
            );
        });
    }

    #[Route(
        path: self::ROUTE_PREFIX . '/{tokenId}',
        methods: ['DELETE'],
        defaults: ['auth_required' => true],
        requirements: ['tokenId' => '[0-9a-f]{32}'],
    )]
    public function delete(string $tokenId, Context $context): JsonResponse
    {
        $this->tokenManagementService->delete($tokenId, $context);

        return new JsonResponse(null, JsonResponse::HTTP_NO_CONTENT);
    }

    #[Route(
        path: self::ROUTE_PREFIX . '/{tokenId}/rotate',
        methods: ['POST'],
        defaults: ['auth_required' => true],
        requirements: ['tokenId' => '[0-9a-f]{32}'],
    )]
    public function rotate(string $tokenId, Context $context): JsonResponse
    {
        $credentials = $this->tokenManagementService->rotate($tokenId, $context);

        return new JsonResponse(['data' => $this->credentialsPayload($credentials)]);
    }

    /**
     * @return array<string, mixed>
     */
    private function summarizeToken(PickwareGraphqlApiTokenEntity $token): array
    {
        return [
            'id' => $token->getId(),
            'name' => $token->getName(),
            'active' => $token->isActive(),
            'createdAt' => $token->getCreatedAt()?->format(\DATE_ATOM),
            'createdBy' => $this->createdByPayload($token),
            'supportAccessValidUntil' => $token->getSupportAccessValidUntil()?->format(\DATE_ATOM),
        ];
    }

    /**
     * @return array{id: string, firstName: string, lastName: string, username: string}|null
     */
    private function createdByPayload(PickwareGraphqlApiTokenEntity $token): ?array
    {
        $user = $token->getCreatedBy();
        if ($user === null) {
            return null;
        }

        return [
            'id' => $user->getId(),
            'firstName' => $user->getFirstName(),
            'lastName' => $user->getLastName(),
            'username' => $user->getUsername(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detailToken(PickwareGraphqlApiTokenEntity $token): array
    {
        $assignments = [];
        foreach ($token->getAccessScopeAssignments() ?? [] as $assignment) {
            $scope = $assignment->getAccessScope();
            $assignments[] = [
                'accessScopeId' => $assignment->getAccessScopeId(),
                'accessLevel' => $assignment->getAccessLevel()->value,
                'technicalName' => $scope?->getTechnicalName(),
                'deprecated' => $scope?->isDeprecated() ?? false,
                'replacementTechnicalName' => $scope?->getReplacementTechnicalName(),
            ];
        }

        return $this->summarizeToken($token) + ['assignments' => $assignments];
    }

    /**
     * @return array<string, string>
     */
    private function credentialsPayload(TokenCredentials $credentials): array
    {
        return [
            'tokenId' => $credentials->tokenId,
            'accessKey' => $credentials->accessKey,
            'secretAccessKey' => $credentials->secretAccessKey,
        ];
    }

    /**
     * @param list<array{accessScopeId: string, accessLevel: string}> $assignments
     *
     * @return list<ScopeAssignmentInput>
     */
    private function parseAssignments(array $assignments): array
    {
        return array_map(
            fn(array $assignment) => new ScopeAssignmentInput(
                $assignment['accessScopeId'],
                AccessLevel::from($assignment['accessLevel']),
            ),
            $assignments,
        );
    }

    /**
     * @param callable(): JsonResponse $work
     */
    private function handleInputErrors(callable $work): JsonResponse
    {
        try {
            return $work();
        } catch (InvalidTokenInputException | SupportAccessException $exception) {
            return new JsonResponse(
                ['errors' => [['message' => $exception->getMessage()]]],
                JsonResponse::HTTP_BAD_REQUEST,
            );
        }
    }
}
