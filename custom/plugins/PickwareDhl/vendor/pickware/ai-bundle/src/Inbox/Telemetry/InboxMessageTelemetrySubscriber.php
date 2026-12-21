<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Inbox\Telemetry;

use DateTimeImmutable;
use Pickware\AiBundle\Inbox\Model\InboxMessageActionDefinition;
use Pickware\AiBundle\Inbox\Model\InboxMessageActionEntity;
use Pickware\AiBundle\Inbox\Model\InboxMessageCollection;
use Pickware\AiBundle\Inbox\Model\InboxMessageDefinition;
use Pickware\AiBundle\Inbox\Model\InboxMessageEntity;
use Pickware\DalBundle\EntityManager;
use Pickware\DalBundle\EntityPreWriteValidationEvent;
use Pickware\DalBundle\EntityWriteValidationEventType;
use Pickware\UsageTelemetryContracts\TelemetryEvent;
use Shopware\Core\Framework\DataAbstractionLayer\EntityWriteResult;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityWrittenEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\ChangeSetAware;
use Shopware\Core\System\StateMachine\Event\StateMachineTransitionEvent;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

// Listens to the writes rather than to our services, so the entity tools and the generic state machine API count too.
class InboxMessageTelemetrySubscriber implements EventSubscriberInterface
{
    public const MESSAGE_RECEIVED_EVENT_NAME = 'shop_metrics_ai_inbox_message_received';
    public const MESSAGE_ASSIGNMENT_EVENT_NAME = 'shop_metrics_ai_inbox_message_assignment';
    public const MESSAGE_STATE_TRANSITION_EVENT_NAME = 'shop_metrics_ai_inbox_message_state_transition';
    public const MESSAGE_ACTION_PERFORMED_EVENT_NAME = 'shop_metrics_ai_inbox_message_action_performed';
    public const SCHEMA_VERSION = 1;

    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            EntityWriteValidationEventType::Pre->getEventName(InboxMessageDefinition::ENTITY_NAME) => 'requestChangeSet',
            EntityWriteValidationEventType::Pre->getEventName(InboxMessageActionDefinition::ENTITY_NAME) => 'requestChangeSet',
            InboxMessageDefinition::ENTITY_NAME . '.written' => 'onInboxMessageWritten',
            InboxMessageActionDefinition::ENTITY_NAME . '.written' => 'onInboxMessageActionWritten',
            StateMachineTransitionEvent::class => 'onStateMachineTransition',
        ];
    }

    // Without a change set, a write that repeats the current value would read as a claim, release or answer.
    public function requestChangeSet(EntityPreWriteValidationEvent $event): void
    {
        foreach ($event->getCommands() as $command) {
            if ($command instanceof ChangeSetAware) {
                $command->requestChangeSet();
            }
        }
    }

    public function onInboxMessageWritten(EntityWrittenEvent $event): void
    {
        $receivedMessageIds = [];
        $assignedUserIdByMessageId = [];
        foreach ($event->getWriteResults() as $writeResult) {
            if ($writeResult->getOperation() === EntityWriteResult::OPERATION_INSERT) {
                $receivedMessageIds[] = $writeResult->getPrimaryKey();
            } elseif (
                $writeResult->getOperation() === EntityWriteResult::OPERATION_UPDATE
                && $writeResult->getChangeSet()?->hasChanged('assigned_user_id')
            ) {
                $assignedUserIdByMessageId[$writeResult->getPrimaryKey()] = $writeResult->getChangeSet()->getAfter('assigned_user_id');
            }
        }
        if ($receivedMessageIds === [] && $assignedUserIdByMessageId === []) {
            return;
        }

        $messageIds = [
            ...$receivedMessageIds,
            ...array_keys($assignedUserIdByMessageId),
        ];
        /** @var InboxMessageCollection $messages */
        $messages = $this->entityManager->findBy(
            InboxMessageDefinition::class,
            ['id' => $messageIds],
            $event->getContext(),
            ['actions'],
        );
        foreach ($receivedMessageIds as $messageId) {
            $message = $messages->get($messageId);
            if ($message === null) {
                continue;
            }
            $this->eventDispatcher->dispatch(new TelemetryEvent(
                self::MESSAGE_RECEIVED_EVENT_NAME,
                self::SCHEMA_VERSION,
                dimensions: self::getMessageDimensions($message),
                measures: [
                    'messages_received_in_period' => 1,
                    'actions_offered' => $message->getActions()->count(),
                ],
            ));
        }
        foreach ($assignedUserIdByMessageId as $messageId => $assignedUserId) {
            $message = $messages->get($messageId);
            if ($message === null) {
                continue;
            }
            $this->eventDispatcher->dispatch(new TelemetryEvent(
                self::MESSAGE_ASSIGNMENT_EVENT_NAME,
                self::SCHEMA_VERSION,
                dimensions: [
                    ...self::getMessageDimensions($message),
                    'assignment' => $assignedUserId === null ? 'released' : 'claimed',
                ],
                measures: [
                    'assignments_in_period' => 1,
                    'seconds_since_received' => self::getSecondsSinceReceived($message),
                ],
            ));
        }
    }

    public function onInboxMessageActionWritten(EntityWrittenEvent $event): void
    {
        $performedActionIds = [];
        foreach ($event->getWriteResults() as $writeResult) {
            $changeSet = $writeResult->getChangeSet();
            if (
                $writeResult->getOperation() === EntityWriteResult::OPERATION_UPDATE
                && $changeSet?->hasChanged('performed_at')
                && $changeSet->getAfter('performed_at') !== null
            ) {
                $performedActionIds[] = $writeResult->getPrimaryKey();
            }
        }
        if ($performedActionIds === []) {
            return;
        }

        $actions = $this->entityManager->findBy(
            InboxMessageActionDefinition::class,
            ['id' => $performedActionIds],
            $event->getContext(),
            ['message'],
        );
        /** @var InboxMessageActionEntity $action */
        foreach ($actions as $action) {
            $this->eventDispatcher->dispatch(new TelemetryEvent(
                self::MESSAGE_ACTION_PERFORMED_EVENT_NAME,
                self::SCHEMA_VERSION,
                dimensions: [
                    ...self::getMessageDimensions($action->getMessage()),
                    'action_technical_name' => $action->getTechnicalName(),
                    'action_carried_out_by' => $action->getTargetAgentId() === null ? 'shop' : 'agent',
                ],
                measures: [
                    'actions_performed_in_period' => 1,
                    'seconds_since_received' => self::getSecondsSinceReceived($action->getMessage()),
                ],
            ));
        }
    }

    public function onStateMachineTransition(StateMachineTransitionEvent $event): void
    {
        if ($event->getEntityName() !== InboxMessageDefinition::ENTITY_NAME) {
            return;
        }

        $message = $this->entityManager->findByPrimaryKey(
            InboxMessageDefinition::class,
            $event->getEntityId(),
            $event->getContext(),
        );
        if (!$message instanceof InboxMessageEntity) {
            return;
        }

        $this->eventDispatcher->dispatch(new TelemetryEvent(
            self::MESSAGE_STATE_TRANSITION_EVENT_NAME,
            self::SCHEMA_VERSION,
            dimensions: [
                ...self::getMessageDimensions($message),
                'from_state' => $event->getFromPlace()->getTechnicalName(),
                'to_state' => $event->getToPlace()->getTechnicalName(),
            ],
            measures: [
                'transitions_in_period' => 1,
                'seconds_since_received' => self::getSecondsSinceReceived($message),
            ],
        ));
    }

    /**
     * Never the subject or text of the message. The reporter sums a day's events that share their dimensions, so the
     * message id keeps each message apart.
     *
     * @return array<string, string>
     */
    private static function getMessageDimensions(InboxMessageEntity $message): array
    {
        return array_filter(
            [
                'message_id' => $message->getId(),
                'message_type' => $message->getType()->value,
                'agent_id' => $message->getAgentId(),
                'run_id' => $message->getRunId(),
            ],
            fn(?string $value) => $value !== null,
        );
    }

    private static function getSecondsSinceReceived(InboxMessageEntity $message): int
    {
        return max(0, (new DateTimeImmutable())->getTimestamp() - $message->getCreatedAt()->getTimestamp());
    }
}
