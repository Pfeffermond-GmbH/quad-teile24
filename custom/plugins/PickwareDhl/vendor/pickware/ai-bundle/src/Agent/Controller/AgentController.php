<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent\Controller;

use Pickware\AiBundle\Acl\PickwareAiFeaturePermissionsProvider;
use Pickware\AiBundle\Agent\AgentConfiguration;
use Pickware\AiBundle\Agent\AgentException;
use Pickware\AiBundle\Agent\AgentService;
use Pickware\AiBundle\Agent\Model\AgentDefinition;
use Pickware\AiBundle\Agent\OperatingProfile\AgentOperatingProfileChange;
use Pickware\AiBundle\Agent\OperatingProfile\AgentOperatingProfileDecision;
use Pickware\AiBundle\Agent\OperatingProfile\AgentOperatingProfileDecisionService;
use Pickware\AiBundle\Agent\PickwareAgentReservedException;
use Pickware\ValidationBundle\Annotation\JsonParameter;
use Pickware\ValidationBundle\Annotation\JsonParameterAsUuid;
use Pickware\ValidationBundle\Annotation\JsonValidation;
use Shopware\Core\Framework\Context;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
#[Route(defaults: ['_routeScope' => ['api']])]
class AgentController
{
    public function __construct(
        private readonly AgentService $agentService,
        private readonly AgentOperatingProfileDecisionService $agentOperatingProfileDecisionService,
    ) {}

    #[Route(
        path: '/api/_action/pickware-ai/start-agent-run',
        methods: ['POST'],
        defaults: ['_acl' => [PickwareAiFeaturePermissionsProvider::AGENTS_PRIVILEGE]],
    )]
    public function startAgentRun(#[JsonParameterAsUuid] string $agentId, Context $context): Response
    {
        try {
            $this->agentService->startRun($agentId, $context);
        } catch (PickwareAgentReservedException $e) {
            return $e->serializeToJsonApiErrors()->toJsonApiErrorResponse(Response::HTTP_BAD_REQUEST);
        } catch (AgentException $e) {
            return $e->serializeToJsonApiErrors()->toJsonApiErrorResponse($e->getHttpStatusCode());
        }

        // A run happens asynchronously and reports through the inbox, so there is nothing about it
        // to answer here.
        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    #[Route(
        path: '/api/_action/pickware-ai/get-agent-status',
        methods: ['GET'],
        defaults: ['_acl' => [PickwareAiFeaturePermissionsProvider::AGENTS_PRIVILEGE]],
    )]
    public function getAgentStatus(#[MapQueryParameter] string $agentId, Context $context): Response
    {
        try {
            $status = $this->agentService->getStatus($agentId, $context);
        } catch (AgentException $e) {
            return $e->serializeToJsonApiErrors()->toJsonApiErrorResponse($e->getHttpStatusCode());
        }

        return new JsonResponse($status);
    }

    #[Route(
        path: '/api/_action/pickware-ai/rotate-agent-email-address',
        methods: ['POST'],
        defaults: ['_acl' => [PickwareAiFeaturePermissionsProvider::AGENTS_PRIVILEGE]],
    )]
    public function rotateAgentEmailAddress(#[JsonParameterAsUuid] string $agentId, Context $context): Response
    {
        try {
            $this->agentService->rotateEmailAddress($agentId, $context);
        } catch (PickwareAgentReservedException $e) {
            return $e->serializeToJsonApiErrors()->toJsonApiErrorResponse(Response::HTTP_BAD_REQUEST);
        } catch (AgentException $e) {
            return $e->serializeToJsonApiErrors()->toJsonApiErrorResponse($e->getHttpStatusCode());
        }

        // The Administration reads the new address from the agent's status, like the previous one.
        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    #[Route(
        path: '/api/_action/pickware-ai/list-agent-runs',
        methods: ['GET'],
        defaults: ['_acl' => [PickwareAiFeaturePermissionsProvider::AGENTS_PRIVILEGE]],
    )]
    public function listAgentRuns(
        #[MapQueryParameter] string $agentId,
        #[MapQueryParameter] ?int $limit,
        #[MapQueryParameter] ?string $before,
        Context $context,
    ): Response {
        try {
            $runPage = $this->agentService->listRuns($agentId, $limit, $before, $context);
        } catch (AgentException $e) {
            return $e->serializeToJsonApiErrors()->toJsonApiErrorResponse($e->getHttpStatusCode());
        }

        return new JsonResponse($runPage);
    }

    #[Route(
        path: '/api/_action/pickware-ai/get-agent-run',
        methods: ['GET'],
        defaults: ['_acl' => [PickwareAiFeaturePermissionsProvider::AGENTS_PRIVILEGE]],
    )]
    public function getAgentRun(
        #[MapQueryParameter] string $agentId,
        #[MapQueryParameter] string $runId,
        Context $context,
    ): Response {
        try {
            $runTranscript = $this->agentService->getRun($agentId, $runId, $context);
        } catch (AgentException $e) {
            return $e->serializeToJsonApiErrors()->toJsonApiErrorResponse($e->getHttpStatusCode());
        }

        return new JsonResponse($runTranscript);
    }

    #[Route(
        path: '/api/_action/pickware-ai/activate-agent',
        methods: ['PUT'],
        defaults: ['_acl' => [PickwareAiFeaturePermissionsProvider::AGENTS_PRIVILEGE]],
    )]
    public function activateAgent(#[JsonParameterAsUuid] string $agentId, Context $context): Response
    {
        try {
            $this->agentService->setActivation($agentId, true, $context);
        } catch (PickwareAgentReservedException $e) {
            return $e->serializeToJsonApiErrors()->toJsonApiErrorResponse(Response::HTTP_BAD_REQUEST);
        } catch (AgentException $e) {
            return $e->serializeToJsonApiErrors()->toJsonApiErrorResponse($e->getHttpStatusCode());
        }

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    #[Route(
        path: '/api/_action/pickware-ai/deactivate-agent',
        methods: ['PUT'],
        defaults: ['_acl' => [PickwareAiFeaturePermissionsProvider::AGENTS_PRIVILEGE]],
    )]
    public function deactivateAgent(#[JsonParameterAsUuid] string $agentId, Context $context): Response
    {
        try {
            $this->agentService->setActivation($agentId, false, $context);
        } catch (PickwareAgentReservedException $e) {
            return $e->serializeToJsonApiErrors()->toJsonApiErrorResponse(Response::HTTP_BAD_REQUEST);
        } catch (AgentException $e) {
            return $e->serializeToJsonApiErrors()->toJsonApiErrorResponse($e->getHttpStatusCode());
        }

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    #[Route(
        path: '/api/_action/pickware-ai/set-agent-email-attachments',
        methods: ['PUT'],
        defaults: ['_acl' => [PickwareAiFeaturePermissionsProvider::AGENTS_PRIVILEGE]],
    )]
    public function setAgentEmailAttachments(
        #[JsonParameterAsUuid] string $agentId,
        #[JsonParameter] bool $emailAttachmentsEnabled,
        Context $context,
    ): Response {
        try {
            $this->agentService->setEmailAttachments($agentId, $emailAttachmentsEnabled, $context);
        } catch (PickwareAgentReservedException $e) {
            return $e->serializeToJsonApiErrors()->toJsonApiErrorResponse(Response::HTTP_BAD_REQUEST);
        } catch (AgentException $e) {
            return $e->serializeToJsonApiErrors()->toJsonApiErrorResponse($e->getHttpStatusCode());
        }

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    #[Route(
        path: '/api/_action/pickware-ai/delete-agent',
        methods: ['POST'],
        defaults: ['_acl' => [PickwareAiFeaturePermissionsProvider::AGENTS_PRIVILEGE]],
    )]
    public function deleteAgent(#[JsonParameterAsUuid] string $agentId, Context $context): Response
    {
        try {
            $this->agentService->deleteAgent($agentId, $context);
        } catch (PickwareAgentReservedException $e) {
            return $e->serializeToJsonApiErrors()->toJsonApiErrorResponse(Response::HTTP_BAD_REQUEST);
        } catch (AgentException $e) {
            return $e->serializeToJsonApiErrors()->toJsonApiErrorResponse($e->getHttpStatusCode());
        }

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * Creates the agent with the given id, or replaces the configuration of the existing one, as an agent draft
     * of the chat proposed it.
     */
    #[JsonValidation(schemaFilePath: 'save-agent-payload.schema.json')]
    #[Route(
        path: '/api/_action/pickware-ai/save-agent',
        methods: ['PUT'],
        defaults: [
            '_acl' => [
                PickwareAiFeaturePermissionsProvider::AGENTS_PRIVILEGE,
                AgentDefinition::ENTITY_NAME . ':create',
                AgentDefinition::ENTITY_NAME . ':update',
            ],
        ],
    )]
    public function saveAgent(#[JsonParameter] AgentConfiguration $agent, Context $context): Response
    {
        try {
            $result = $this->agentService->setAgent($agent, $context);
        } catch (PickwareAgentReservedException $e) {
            return $e->serializeToJsonApiErrors()->toJsonApiErrorResponse(Response::HTTP_BAD_REQUEST);
        } catch (AgentException $e) {
            return $e->serializeToJsonApiErrors()->toJsonApiErrorResponse($e->getHttpStatusCode());
        }

        return new JsonResponse($result);
    }

    #[JsonValidation(schemaFilePath: 'decide-agent-operating-profile-change-payload.schema.json')]
    #[Route(
        path: '/api/_action/pickware-ai/decide-agent-operating-profile-change',
        methods: ['POST'],
        defaults: ['_acl' => [PickwareAiFeaturePermissionsProvider::INBOX_PRIVILEGE]],
    )]
    public function decideAgentOperatingProfileChange(
        #[JsonParameter] string $agentId,
        #[JsonParameter] AgentOperatingProfileChange $change,
        #[JsonParameter] int $draftRevision,
        #[JsonParameter] AgentOperatingProfileDecision $decision,
        Context $context,
    ): Response {
        try {
            $result = $this->agentOperatingProfileDecisionService->decide(
                $agentId,
                $change,
                $draftRevision,
                $decision,
                $context,
            );
        } catch (AgentException $e) {
            return $e->serializeToJsonApiErrors()->toJsonApiErrorResponse($e->getHttpStatusCode());
        }

        return new JsonResponse($result);
    }
}
