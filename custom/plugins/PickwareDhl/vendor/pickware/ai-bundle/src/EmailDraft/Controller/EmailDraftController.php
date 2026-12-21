<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\EmailDraft\Controller;

use Pickware\AiBundle\Acl\PickwareAiFeaturePermissionsProvider;
use Pickware\AiBundle\EmailDraft\EmailDraft;
use Pickware\AiBundle\EmailDraft\EmailDraftException;
use Pickware\AiBundle\EmailDraft\EmailDraftService;
use Pickware\ValidationBundle\Annotation\JsonParameter;
use Pickware\ValidationBundle\Annotation\JsonValidation;
use Shopware\Core\Framework\Context;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
#[Route(defaults: ['_routeScope' => ['api']])]
class EmailDraftController
{
    // Shopware's own privilege to send e-mails through the Admin API, which the chat requires to draft one at all.
    private const SEND_EMAIL_PRIVILEGE = 'api_send_email';

    public function __construct(
        private readonly EmailDraftService $emailDraftService,
    ) {}

    #[JsonValidation(schemaFilePath: 'send-email-draft-payload.schema.json')]
    #[Route(
        path: '/api/_action/pickware-ai/send-email-draft',
        methods: ['POST'],
        defaults: [
            '_acl' => [
                PickwareAiFeaturePermissionsProvider::CHAT_PRIVILEGE,
                self::SEND_EMAIL_PRIVILEGE,
            ],
        ],
    )]
    public function sendEmailDraft(#[JsonParameter] EmailDraft $emailDraft, Context $context): Response
    {
        try {
            $this->emailDraftService->sendEmailDraft($emailDraft, $context);
        } catch (EmailDraftException $e) {
            if (!$e->isRejectionOfTheDraft()) {
                throw $e;
            }

            return $e->serializeToJsonApiErrors()->toJsonApiErrorResponse(
                $e->isSendingDisabled() ? Response::HTTP_FORBIDDEN : Response::HTTP_BAD_REQUEST,
            );
        }

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
