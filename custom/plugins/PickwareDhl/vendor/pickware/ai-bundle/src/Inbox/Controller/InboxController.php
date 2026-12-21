<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Inbox\Controller;

use Pickware\AiBundle\Acl\PickwareAiFeaturePermissionsProvider;
use Pickware\AiBundle\Agent\AgentException;
use Pickware\AiBundle\Inbox\InboxException;
use Pickware\AiBundle\Inbox\InboxMessageActionException;
use Pickware\AiBundle\Inbox\InboxMessageActionPerformer;
use Pickware\AiBundle\Inbox\InboxService;
use Pickware\ShopwareExtensionsBundle\Context\ContextExtension;
use Pickware\ValidationBundle\Annotation\JsonParameter;
use Pickware\ValidationBundle\Annotation\JsonParameterAsUuid;
use Shopware\Core\Framework\Context;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

#[AsController]
#[Route(defaults: ['_routeScope' => ['api']])]
class InboxController
{
    private const CHAT_SESSION_ID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/D';

    public function __construct(
        private readonly InboxMessageActionPerformer $inboxMessageActionPerformer,
        private readonly InboxService $inboxService,
    ) {}

    #[Route(
        path: '/api/_action/pickware-ai/inbox-message-action/{actionId}/perform',
        methods: ['POST'],
        defaults: ['_acl' => [PickwareAiFeaturePermissionsProvider::INBOX_PRIVILEGE]],
    )]
    public function performInboxMessageAction(string $actionId, Context $context): Response
    {
        try {
            $answer = $this->inboxMessageActionPerformer->performAction($actionId, $context);
        } catch (InboxMessageActionException $e) {
            return $e->serializeToJsonApiError()->toJsonApiErrorResponse($e->getHttpStatusCode());
        } catch (AgentException $e) {
            return $e->serializeToJsonApiErrors()->toJsonApiErrorResponse($e->getHttpStatusCode());
        }

        return new JsonResponse($answer);
    }

    #[Route(
        path: '/api/_action/pickware-ai/claim-inbox-message',
        methods: ['POST'],
        defaults: ['_acl' => [PickwareAiFeaturePermissionsProvider::INBOX_PRIVILEGE]],
    )]
    public function claimInboxMessage(#[JsonParameterAsUuid] string $messageId, Context $context): Response
    {
        try {
            $userId = ContextExtension::findUserId($context);
            if ($userId === null) {
                throw InboxException::noUserInContext();
            }

            $this->inboxService->claimMessage($messageId, $userId, $context);
        } catch (InboxException $e) {
            return $e->serializeToJsonApiErrors()->toJsonApiErrorResponse(Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    #[Route(
        path: '/api/_action/pickware-ai/release-inbox-message',
        methods: ['POST'],
        defaults: ['_acl' => [PickwareAiFeaturePermissionsProvider::INBOX_PRIVILEGE]],
    )]
    public function releaseInboxMessage(#[JsonParameterAsUuid] string $messageId, Context $context): Response
    {
        try {
            $userId = ContextExtension::findUserId($context);
            if ($userId === null) {
                throw InboxException::noUserInContext();
            }

            $this->inboxService->releaseMessage($messageId, $userId, $context);
        } catch (InboxException $e) {
            return $e->serializeToJsonApiErrors()->toJsonApiErrorResponse(Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    #[Route(
        path: '/api/_action/pickware-ai/start-inbox-message-chat',
        methods: ['POST'],
        defaults: ['_acl' => [PickwareAiFeaturePermissionsProvider::INBOX_PRIVILEGE]],
    )]
    public function startInboxMessageChat(
        #[JsonParameterAsUuid] string $messageId,
        #[JsonParameter(validations: [new NotBlank(), new Regex(self::CHAT_SESSION_ID_PATTERN)])] string $chatSessionId,
        Context $context,
        #[JsonParameter(validations: [new NotBlank(allowNull: true), new Regex(self::CHAT_SESSION_ID_PATTERN)])]
        ?string $replacedChatSessionId = null,
    ): Response {
        try {
            $userId = ContextExtension::findUserId($context);
            if ($userId === null) {
                throw InboxException::noUserInContext();
            }

            $this->inboxService->startChat($messageId, $chatSessionId, $userId, $replacedChatSessionId, $context);
        } catch (InboxException $e) {
            return $e->serializeToJsonApiErrors()->toJsonApiErrorResponse(Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
