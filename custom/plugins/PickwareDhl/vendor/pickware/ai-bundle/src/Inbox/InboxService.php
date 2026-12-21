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

use Pickware\AiBundle\Agent\Model\AgentDefinition;
use Pickware\AiBundle\Inbox\Model\InboxMessageAgentSnapshot;
use Pickware\AiBundle\Inbox\Model\InboxMessageContextElementEntity;
use Pickware\AiBundle\Inbox\Model\InboxMessageDefinition;
use Pickware\AiBundle\Inbox\Model\InboxMessageEntity;
use Pickware\AiBundle\Inbox\Model\InboxMessageStepEntity;
use Pickware\AiBundle\Inbox\Model\InboxMessageType;
use Pickware\DalBundle\EntityManager;
use Pickware\DalBundle\Translation;
use Pickware\ShopwareExtensionsBundle\EntitySnapshotGeneration\EntitySnapshotService;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\NumberRange\ValueGenerator\NumberRangeValueGeneratorInterface;
use Shopware\Core\System\StateMachine\StateMachineRegistry;

/**
 * @phpstan-import-type InboxMessageStepPayload from InboxMessageStepEntity
 * @phpstan-import-type InboxMessageContextElementPayload from InboxMessageContextElementEntity
 *
 * @phpstan-type InboxMessageCreationPayload array{
 *     agentId: string,
 *     runId?: string,
 *     type: InboxMessageType,
 *     subject: Translation,
 *     summary?: Translation|null,
 *     body: string,
 *     actionsDescription?: Translation|null,
 *     assignedUserId?: string|null,
 *     actions?: list<array{
 *         id?: string,
 *         messageId?: string,
 *         position: int,
 *         technicalName: string,
 *         label: Translation,
 *         targetAgentId?: string|null,
 *         payload: array<string, mixed>,
 *     }>,
 *     steps?: list<InboxMessageStepPayload>,
 *     contextElements?: list<InboxMessageContextElementPayload>,
 * }
 */
class InboxService
{
    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly EntitySnapshotService $entitySnapshotService,
        private readonly StateMachineRegistry $stateMachineRegistry,
        private readonly NumberRangeValueGeneratorInterface $numberRangeValueGenerator,
    ) {}

    /**
     * @param InboxMessageCreationPayload $payload
     */
    public function addMessage(array $payload, Context $context): string
    {
        $agentId = $payload['agentId'];
        unset($payload['agentId']);

        $agentSnapshotData = $this->entitySnapshotService->generateSnapshots(
            AgentDefinition::class,
            [$agentId],
            $context,
        )[$agentId];
        $agentSnapshot = InboxMessageAgentSnapshot::fromArray($agentSnapshotData);

        $initialState = $this->stateMachineRegistry->getStateMachine(
            InboxMessageStateMachine::TECHNICAL_NAME,
            $context,
        )->getInitialState();

        $messageId = Uuid::randomHex();
        $this->entityManager->create(
            InboxMessageDefinition::class,
            [
                [
                    ...$payload,
                    'id' => $messageId,
                    'number' => $this->numberRangeValueGenerator->getValue(InboxMessageNumberRange::TECHNICAL_NAME, $context, null),
                    'agentId' => $agentId,
                    'agentSnapshot' => $agentSnapshot,
                    'stateId' => $initialState->getId(),
                    'actions' => $payload['actions'] ?? [],
                ],
            ],
            $context,
        );

        return $messageId;
    }

    /**
     * @throws InboxException
     */
    public function claimMessage(string $messageId, string $userId, Context $context): void
    {
        $this->getMessage($messageId, $context);

        $this->assignMessage($messageId, $userId, $context);
    }

    /**
     * @throws InboxException
     */
    public function releaseMessage(string $messageId, string $userId, Context $context): void
    {
        $this->entityManager->runInTransactionWithRetry(
            function() use ($messageId, $userId, $context): void {
                $this->entityManager->lockPessimistically(
                    InboxMessageDefinition::class,
                    ['id' => $messageId],
                    $context,
                );
                $message = $this->getMessage($messageId, $context);
                if ($message->getAssignedUserId() !== $userId) {
                    throw InboxException::messageNotAssignedToUser($messageId, $userId);
                }

                $this->assignMessage($messageId, null, $context);
            },
        );
    }

    /**
     * Whoever chats with the agent about a message works on it, so its one chat is continued only by its assignee,
     * and only until the message is done. A chat whose session the chat worker no longer has is replaced by naming
     * that session, which only succeeds while the message still refers to it.
     *
     * @throws InboxException
     */
    public function startChat(
        string $messageId,
        string $chatSessionId,
        string $userId,
        ?string $replacedChatSessionId,
        Context $context,
    ): void {
        $this->entityManager->runInTransactionWithRetry(
            function() use ($messageId, $chatSessionId, $userId, $context, $replacedChatSessionId): void {
                $this->entityManager->lockPessimistically(
                    InboxMessageDefinition::class,
                    ['id' => $messageId],
                    $context,
                );
                $message = $this->getMessage($messageId, $context, ['state']);
                if ($message->getState()->getTechnicalName() === InboxMessageStateMachine::STATE_DONE) {
                    throw InboxException::messageIsDone($messageId);
                }
                $assignedUserId = $message->getAssignedUserId();
                if ($assignedUserId !== null && $assignedUserId !== $userId) {
                    throw InboxException::messageAssignedToAnotherUser($messageId, $assignedUserId);
                }
                $existingChatSessionId = $message->getChatSessionId();
                if (
                    $existingChatSessionId !== null
                    && $existingChatSessionId !== $chatSessionId
                    && $existingChatSessionId !== $replacedChatSessionId
                ) {
                    throw InboxException::messageHasAnotherChatSession($messageId, $existingChatSessionId);
                }

                $this->entityManager->update(
                    InboxMessageDefinition::class,
                    [
                        [
                            'id' => $messageId,
                            'assignedUserId' => $userId,
                            'chatSessionId' => $chatSessionId,
                        ],
                    ],
                    $context,
                );
            },
        );
    }

    /**
     * @param list<string> $associations
     */
    private function getMessage(string $messageId, Context $context, array $associations = []): InboxMessageEntity
    {
        $message = $this->entityManager->findByPrimaryKey(
            InboxMessageDefinition::class,
            $messageId,
            $context,
            $associations,
        );
        if (!$message instanceof InboxMessageEntity) {
            throw InboxException::messageNotFound($messageId);
        }

        return $message;
    }

    private function assignMessage(string $messageId, ?string $userId, Context $context): void
    {
        $this->entityManager->update(
            InboxMessageDefinition::class,
            [
                [
                    'id' => $messageId,
                    'assignedUserId' => $userId,
                ],
            ],
            $context,
        );
    }
}
