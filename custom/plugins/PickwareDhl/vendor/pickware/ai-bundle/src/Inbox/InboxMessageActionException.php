<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Inbox;

use Exception;
use Pickware\HttpUtils\JsonApi\JsonApiError;
use Pickware\HttpUtils\JsonApi\JsonApiErrorSerializable;
use Symfony\Component\HttpFoundation\Response;

class InboxMessageActionException extends Exception implements JsonApiErrorSerializable
{
    private const ERROR_CODE_NAMESPACE = 'PICKWARE_AI__INBOX_MESSAGE_ACTION__';
    public const ACTION_NOT_FOUND = self::ERROR_CODE_NAMESPACE . 'ACTION_NOT_FOUND';
    public const ACTION_ALREADY_PERFORMED = self::ERROR_CODE_NAMESPACE . 'ACTION_ALREADY_PERFORMED';
    public const ACTION_HAS_NO_AGENT = self::ERROR_CODE_NAMESPACE . 'ACTION_HAS_NO_AGENT';
    public const MESSAGE_ALREADY_ANSWERED = self::ERROR_CODE_NAMESPACE . 'MESSAGE_ALREADY_ANSWERED';
    public const MESSAGE_ALREADY_DONE = self::ERROR_CODE_NAMESPACE . 'MESSAGE_ALREADY_DONE';
    public const AGENT_NOT_FOUND = self::ERROR_CODE_NAMESPACE . 'AGENT_NOT_FOUND';
    public const AGENT_CANNOT_CARRY_OUT_ACTION = self::ERROR_CODE_NAMESPACE . 'AGENT_CANNOT_CARRY_OUT_ACTION';
    public const AGENT_RUNTIME_CANNOT_BE_REACHED = self::ERROR_CODE_NAMESPACE . 'AGENT_RUNTIME_CANNOT_BE_REACHED';
    public const AGENT_REFUSED_THE_ANSWER = self::ERROR_CODE_NAMESPACE . 'AGENT_REFUSED_THE_ANSWER';
    public const AGENTS_FEATURE_NOT_ACTIVE = self::ERROR_CODE_NAMESPACE . 'AGENTS_FEATURE_NOT_ACTIVE';

    public function __construct(
        private readonly JsonApiError $jsonApiError,
        private readonly int $httpStatusCode,
    ) {
        parent::__construct($jsonApiError->getDetail() ?? 'Unknown error');
    }

    public function serializeToJsonApiError(): JsonApiError
    {
        return $this->jsonApiError;
    }

    /**
     * The status the boundary answers with, decided by whoever raises the error rather than by the controller.
     */
    public function getHttpStatusCode(): int
    {
        return $this->httpStatusCode;
    }

    public static function actionNotFound(string $actionId): self
    {
        return new self(
            new JsonApiError([
                'code' => self::ACTION_NOT_FOUND,
                'title' => 'Inbox message action not found',
                'detail' => sprintf('The inbox message action with id "%s" does not exist.', $actionId),
                'meta' => ['actionId' => $actionId],
            ]),
            Response::HTTP_NOT_FOUND,
        );
    }

    public static function actionAlreadyPerformed(string $actionId): self
    {
        return new self(
            new JsonApiError([
                'code' => self::ACTION_ALREADY_PERFORMED,
                'title' => 'Inbox message action already performed',
                'detail' => sprintf('The inbox message action with id "%s" has already been performed.', $actionId),
                'meta' => ['actionId' => $actionId],
            ]),
            Response::HTTP_CONFLICT,
        );
    }

    public static function messageAlreadyAnswered(string $actionId): self
    {
        return new self(
            new JsonApiError([
                'code' => self::MESSAGE_ALREADY_ANSWERED,
                'title' => 'Inbox message already answered',
                'detail' => sprintf(
                    'Another action of the message the action with id "%s" belongs to has already been performed. The actions of one message are alternative answers.',
                    $actionId,
                ),
                'meta' => ['actionId' => $actionId],
            ]),
            Response::HTTP_CONFLICT,
        );
    }

    public static function messageAlreadyDone(string $actionId): self
    {
        return new self(
            new JsonApiError([
                'code' => self::MESSAGE_ALREADY_DONE,
                'title' => 'Inbox message already done',
                'detail' => sprintf(
                    'The message the action with id "%s" belongs to is done, and a message that is done takes no further answer.',
                    $actionId,
                ),
                'meta' => ['actionId' => $actionId],
            ]),
            Response::HTTP_CONFLICT,
        );
    }

    public static function agentNotFound(string $actionId, string $agentId): self
    {
        return new self(
            new JsonApiError([
                'code' => self::AGENT_NOT_FOUND,
                'title' => 'Agent not found',
                'detail' => sprintf(
                    'The action with id "%s" names the agent with id "%s", which does not exist in this shop.',
                    $actionId,
                    $agentId,
                ),
                'meta' => [
                    'actionId' => $actionId,
                    'agentId' => $agentId,
                ],
            ]),
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    public static function agentCannotCarryOutTheAction(string $actionId, string $agentId): self
    {
        return new self(
            new JsonApiError([
                'code' => self::AGENT_CANNOT_CARRY_OUT_ACTION,
                'title' => 'Agent cannot carry out the inbox message action',
                'detail' => sprintf(
                    'The action with id "%s" was not performed, because the agent that should carry it out is switched off.',
                    $actionId,
                ),
                'meta' => [
                    'actionId' => $actionId,
                    'agentId' => $agentId,
                ],
            ]),
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    public static function agentRefusedTheAnswer(string $actionId, string $agentId, ?string $reason): self
    {
        return new self(
            new JsonApiError([
                'code' => self::AGENT_REFUSED_THE_ANSWER,
                'title' => 'Agent refused the answer',
                'detail' => sprintf(
                    'The agent with id "%s" did not take the answer of the inbox message action with id "%s"%s',
                    $agentId,
                    $actionId,
                    $reason === null ? '.' : sprintf(': %s', $reason),
                ),
                'meta' => [
                    'actionId' => $actionId,
                    'agentId' => $agentId,
                ],
            ]),
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    public static function agentRuntimeCannotBeReached(string $actionId): self
    {
        return new self(
            new JsonApiError([
                'code' => self::AGENT_RUNTIME_CANNOT_BE_REACHED,
                'title' => 'Pickware AI runtime cannot be reached',
                'detail' => sprintf(
                    'The action with id "%s" was not performed, because this shop cannot reach the Pickware AI runtime that would carry it out.',
                    $actionId,
                ),
                'meta' => ['actionId' => $actionId],
            ]),
            Response::HTTP_SERVICE_UNAVAILABLE,
        );
    }

    public static function actionHasNoAgent(string $actionId): self
    {
        return new self(
            new JsonApiError([
                'code' => self::ACTION_HAS_NO_AGENT,
                'title' => 'Inbox message action has no agent to carry it out',
                'detail' => sprintf(
                    'The inbox message action with id "%s" names no agent, and nothing in the shop carries it out.',
                    $actionId,
                ),
                'meta' => ['actionId' => $actionId],
            ]),
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    public static function agentsFeatureIsNotActive(): self
    {
        return new self(
            new JsonApiError([
                'code' => self::AGENTS_FEATURE_NOT_ACTIVE,
                'title' => 'Custom agents feature is not active',
                'detail' => 'The custom agents feature is not active in this shop, so an inbox message action cannot be carried out.',
            ]),
            Response::HTTP_CONFLICT,
        );
    }
}
