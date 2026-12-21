<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\Client\Controller;

use DomainException;
use Pickware\DalBundle\EntityManager;
use Pickware\OAuthBundle\Client\ClientError;
use Pickware\OAuthBundle\Client\ClientMetadataValidationException;
use Pickware\OAuthBundle\Client\ClientMetadataValidator;
use Pickware\OAuthBundle\Client\ClientRegistrationType;
use Pickware\OAuthBundle\Client\ClientService;
use Pickware\OAuthBundle\Client\Model\PickwareOAuthClientDefinition;
use Pickware\OAuthBundle\Client\Model\PickwareOAuthClientEntity;
use Pickware\OAuthBundle\Client\Model\PickwareOAuthClientValidationException;
use Pickware\OAuthBundle\OAuth\PickwareOAuthScopeRepository;
use Pickware\ValidationBundle\Annotation\JsonParameterAsUuid;
use Pickware\ValidationBundle\Annotation\JsonValidation;
use Shopware\Core\Framework\Context;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Annotation\Route;

#[AsController]
#[Route(defaults: ['_routeScope' => ['api']])]
class ClientController
{
    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly PickwareOAuthScopeRepository $scopeRepository,
        private readonly ClientService $clientService,
        private readonly ClientMetadataValidator $clientMetadataValidator,
    ) {}

    #[Route(
        path: '/api/_action/pickware-oauth/scopes',
        defaults: ['_acl' => ['pickware_oauth_client:read']],
        methods: ['GET'],
    )]
    public function listScopes(): JsonResponse
    {
        return new JsonResponse(['data' => $this->scopeRepository->getRecognizedScopes()]);
    }

    #[Route(
        path: '/api/_action/pickware-oauth/clients',
        defaults: ['_acl' => ['pickware_oauth_client:write']],
        methods: ['POST'],
    )]
    #[JsonValidation(schemaFilePath: 'create-client-payload.schema.json')]
    public function createClient(Request $request, Context $context): JsonResponse
    {
        try {
            $metadata = $this->clientMetadataValidator->validateAndNormalizeAdminPayload($request->request->all());
        } catch (ClientMetadataValidationException $exception) {
            return ClientError::invalidClientMetadata($exception)
                ->serializeToJsonApiErrors()
                ->toJsonApiErrorResponse(Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse([
            'data' => $this->clientService->createClient($metadata, context: $context),
        ]);
    }

    #[Route(
        path: '/api/_action/pickware-oauth/update-client',
        defaults: ['_acl' => ['pickware_oauth_client:write']],
        methods: ['POST'],
    )]
    #[JsonValidation(schemaFilePath: 'update-client-payload.schema.json')]
    public function updateClient(
        #[JsonParameterAsUuid] string $clientId,
        Request $request,
        Context $context,
    ): JsonResponse {
        /** @var PickwareOAuthClientEntity|null $client */
        $client = $this->entityManager->findByPrimaryKey(PickwareOAuthClientDefinition::class, $clientId, $context);
        if ($client === null) {
            return ClientError::clientNotFound()
                ->serializeToJsonApiErrors()
                ->toJsonApiErrorResponse(Response::HTTP_NOT_FOUND);
        }

        $updatePayload = $request->toArray();
        // The payload addresses the client by `clientId`, which is also the name of one of its immutable fields.
        unset($updatePayload['clientId']);

        if ($updatePayload === []) {
            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        }

        if ($client->getRegistrationType() === ClientRegistrationType::ClientIdMetadataDocument) {
            $cimdManagedFields = array_values(array_intersect(['redirectUris', 'allowedScopes'], array_keys($updatePayload)));
            if ($cimdManagedFields !== []) {
                return ClientError::fieldsAreManagedByCimdDocument($cimdManagedFields)
                    ->serializeToJsonApiErrors()
                    ->toJsonApiErrorResponse(Response::HTTP_BAD_REQUEST);
            }
        }

        try {
            $this->entityManager->update(
                PickwareOAuthClientDefinition::class,
                [array_merge(['id' => $clientId], $updatePayload)],
                $context,
            );
        } catch (PickwareOAuthClientValidationException $exception) {
            return $exception
                ->serializeToJsonApiErrors()
                ->toJsonApiErrorResponse(Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    #[Route(
        path: '/api/_action/pickware-oauth/delete-client',
        defaults: ['_acl' => ['pickware_oauth_client:write']],
        methods: ['POST'],
    )]
    public function deleteClient(
        #[JsonParameterAsUuid] string $clientId,
        Context $context,
    ): JsonResponse {
        if ($this->entityManager->findByPrimaryKey(PickwareOAuthClientDefinition::class, $clientId, $context) === null) {
            return ClientError::clientNotFound()
                ->serializeToJsonApiErrors()
                ->toJsonApiErrorResponse(Response::HTTP_NOT_FOUND);
        }

        $this->entityManager->delete(PickwareOAuthClientDefinition::class, [$clientId], $context);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    #[Route(
        path: '/api/_action/pickware-oauth/regenerate-client-secret',
        defaults: ['_acl' => ['pickware_oauth_client:write']],
        methods: ['POST'],
    )]
    public function postRegenerateClientSecret(
        #[JsonParameterAsUuid] string $clientId,
        Context $context,
    ): JsonResponse {
        /** @var PickwareOAuthClientEntity|null $client */
        $client = $this->entityManager->findByPrimaryKey(
            PickwareOAuthClientDefinition::class,
            $clientId,
            $context,
        );

        if ($client === null) {
            return ClientError::clientNotFound()
                ->serializeToJsonApiErrors()
                ->toJsonApiErrorResponse(Response::HTTP_NOT_FOUND);
        }

        try {
            $plaintextSecret = $this->clientService->regenerateSecret($clientId, $context);
        } catch (DomainException $exception) {
            return ClientError::secretCannotBeRegenerated($exception)
                ->serializeToJsonApiErrors()
                ->toJsonApiErrorResponse(Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse(['data' => ['clientSecret' => $plaintextSecret]]);
    }

    #[Route(
        path: '/api/_action/pickware-oauth/get-client-usage',
        defaults: ['_acl' => ['pickware_oauth_client:read']],
        methods: ['POST'],
    )]
    public function getClientUsage(
        #[JsonParameterAsUuid] string $clientId,
        Context $context,
    ): JsonResponse {
        /** @var PickwareOAuthClientEntity|null $client */
        $client = $this->entityManager->findByPrimaryKey(
            PickwareOAuthClientDefinition::class,
            $clientId,
            $context,
        );

        if ($client === null) {
            return ClientError::clientNotFound()
                ->serializeToJsonApiErrors()
                ->toJsonApiErrorResponse(Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse(['data' => $this->clientService->buildClientUsage($clientId, $context)]);
    }

    #[Route(
        path: '/api/_action/pickware-oauth/list-client-authorized-users',
        defaults: ['_acl' => ['pickware_oauth_client:read']],
        methods: ['POST'],
    )]
    public function listAuthorizedUsers(
        #[JsonParameterAsUuid] string $clientId,
        Context $context,
    ): JsonResponse {
        /** @var PickwareOAuthClientEntity|null $client */
        $client = $this->entityManager->findByPrimaryKey(
            PickwareOAuthClientDefinition::class,
            $clientId,
            $context,
        );

        if ($client === null) {
            return ClientError::clientNotFound()
                ->serializeToJsonApiErrors()
                ->toJsonApiErrorResponse(Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse([
            'data' => $this->clientService->listAuthorizedUsers($clientId, $context),
        ]);
    }
}
