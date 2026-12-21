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
use Pickware\HttpUtils\JsonApi\JsonApiErrors;
use Pickware\HttpUtils\JsonApi\JsonApiErrorsSerializable;
use Pickware\HttpUtils\JsonApi\LocalizableJsonApiError;

class InboxException extends Exception implements JsonApiErrorsSerializable
{
    private const ERROR_CODE_NAMESPACE = 'PICKWARE_AI__INBOX__';
    public const MESSAGE_NOT_FOUND = self::ERROR_CODE_NAMESPACE . 'MESSAGE_NOT_FOUND';
    public const MESSAGE_NOT_ASSIGNED_TO_USER = self::ERROR_CODE_NAMESPACE . 'MESSAGE_NOT_ASSIGNED_TO_USER';
    public const NO_USER_IN_CONTEXT = self::ERROR_CODE_NAMESPACE . 'NO_USER_IN_CONTEXT';
    public const MESSAGE_ASSIGNED_TO_ANOTHER_USER = self::ERROR_CODE_NAMESPACE . 'MESSAGE_ASSIGNED_TO_ANOTHER_USER';
    public const MESSAGE_HAS_ANOTHER_CHAT_SESSION = self::ERROR_CODE_NAMESPACE . 'MESSAGE_HAS_ANOTHER_CHAT_SESSION';
    public const MESSAGE_DONE = self::ERROR_CODE_NAMESPACE . 'MESSAGE_DONE';

    public function __construct(private readonly JsonApiErrors $jsonApiErrors)
    {
        parent::__construct($jsonApiErrors->getThrowableMessage());
    }

    public function serializeToJsonApiErrors(): JsonApiErrors
    {
        return $this->jsonApiErrors;
    }

    public static function messageNotFound(string $messageId): self
    {
        return new self(new JsonApiErrors([
            new LocalizableJsonApiError([
                'code' => self::MESSAGE_NOT_FOUND,
                'title' => [
                    'en' => 'Message not found',
                    'de' => 'Nachricht nicht gefunden',
                ],
                'detail' => [
                    'en' => sprintf('There is no inbox message with ID "%s" in this shop.', $messageId),
                    'de' => sprintf('Es gibt in diesem Shop keine Inbox-Nachricht mit der ID "%s".', $messageId),
                ],
                'meta' => ['messageId' => $messageId],
            ]),
        ]));
    }

    public static function messageNotAssignedToUser(string $messageId, string $userId): self
    {
        return new self(new JsonApiErrors([
            new LocalizableJsonApiError([
                'code' => self::MESSAGE_NOT_ASSIGNED_TO_USER,
                'title' => [
                    'en' => 'Message not assigned to you',
                    'de' => 'Nachricht ist Dir nicht zugewiesen',
                ],
                'detail' => [
                    'en' => 'The message is not assigned to you, so you cannot remove its assignment. Only the user it is assigned to can do that.',
                    'de' => 'Die Nachricht ist Dir nicht zugewiesen, daher kannst Du ihre Zuweisung nicht aufheben. Das kann nur der Benutzer, dem sie zugewiesen ist.',
                ],
                'meta' => [
                    'messageId' => $messageId,
                    'userId' => $userId,
                ],
            ]),
        ]));
    }

    public static function noUserInContext(): self
    {
        return new self(new JsonApiErrors([
            new LocalizableJsonApiError([
                'code' => self::NO_USER_IN_CONTEXT,
                'title' => [
                    'en' => 'No user',
                    'de' => 'Kein Benutzer',
                ],
                'detail' => [
                    'en' => 'An inbox message can only be assigned on behalf of a user, but this request was not made by one.',
                    'de' => 'Eine Inbox-Nachricht kann nur im Namen eines Benutzers zugewiesen werden, aber diese Anfrage stammt von keinem Benutzer.',
                ],
            ]),
        ]));
    }

    public static function messageAssignedToAnotherUser(string $messageId, string $assignedUserId): self
    {
        return new self(new JsonApiErrors([
            new LocalizableJsonApiError([
                'code' => self::MESSAGE_ASSIGNED_TO_ANOTHER_USER,
                'title' => [
                    'en' => 'Message assigned to someone else',
                    'de' => 'Nachricht ist jemand anderem zugewiesen',
                ],
                'detail' => [
                    'en' => 'The message is assigned to another user, so you cannot chat with its agent. Only the user it is assigned to can do that.',
                    'de' => 'Die Nachricht ist einem anderen Benutzer zugewiesen, daher kannst Du nicht mit ihrem Agenten chatten. Das kann nur der Benutzer, dem sie zugewiesen ist.',
                ],
                'meta' => [
                    'messageId' => $messageId,
                    'assignedUserId' => $assignedUserId,
                ],
            ]),
        ]));
    }

    public static function messageHasAnotherChatSession(string $messageId, string $chatSessionId): self
    {
        return new self(new JsonApiErrors([
            new LocalizableJsonApiError([
                'code' => self::MESSAGE_HAS_ANOTHER_CHAT_SESSION,
                'title' => [
                    'en' => 'Chat already started',
                    'de' => 'Chat bereits begonnen',
                ],
                'detail' => [
                    'en' => 'A chat about this message has already been started. Reload the message to continue that chat.',
                    'de' => 'Zu dieser Nachricht wurde bereits ein Chat begonnen. Lade die Nachricht neu, um diesen Chat fortzusetzen.',
                ],
                'meta' => [
                    'messageId' => $messageId,
                    'chatSessionId' => $chatSessionId,
                ],
            ]),
        ]));
    }

    public static function messageIsDone(string $messageId): self
    {
        return new self(new JsonApiErrors([
            new LocalizableJsonApiError([
                'code' => self::MESSAGE_DONE,
                'title' => [
                    'en' => 'Message is done',
                    'de' => 'Nachricht ist erledigt',
                ],
                'detail' => [
                    'en' => 'The message is done, so you cannot chat with its agent about it any more.',
                    'de' => 'Die Nachricht ist erledigt, daher kannst Du nicht mehr mit ihrem Agenten darüber chatten.',
                ],
                'meta' => [
                    'messageId' => $messageId,
                ],
            ]),
        ]));
    }
}
