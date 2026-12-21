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

use Closure;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Pickware\AiBundle\Agent\AgentException;
use Pickware\AiBundle\Agent\AgentService;
use Pickware\AiBundle\Agent\AgentsProductionFeatureFlag;
use Pickware\AiBundle\Agent\Model\AgentDefinition;
use Pickware\AiBundle\Agent\Model\AgentEntity;
use Pickware\AiBundle\Agent\Runtime\AgentRuntimeClient;
use Pickware\AiBundle\Agent\Runtime\AgentRuntimeEvent;
use Pickware\AiBundle\Agent\Runtime\AgentRuntimeUnavailableException;
use Pickware\AiBundle\AgentEvent\AgentEventType;
use Pickware\AiBundle\Inbox\Model\InboxMessageActionDefinition;
use Pickware\AiBundle\Inbox\Model\InboxMessageActionEntity;
use Pickware\AiBundle\Inbox\Model\InboxMessageDefinition;
use Pickware\DalBundle\EntityManager;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\StateMachine\StateMachineRegistry;
use Shopware\Core\System\StateMachine\Transition;

class InboxMessageActionPerformer
{
    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly Connection $db,
        private readonly AgentRuntimeClient $agentRuntimeClient,
        private readonly AgentService $agentService,
        private readonly StateMachineRegistry $stateMachineRegistry,
        private readonly FeatureFlagService $featureFlagService,
        private readonly InboxMessageActionHandlerRegistry $actionHandlerRegistry,
    ) {}

    /**
     * Hands the operator's answer to the agent the action names, which carries it out in a run of its own, or else
     * carries it out with the handler that owns the action. Either way the answer reaches its taker before it is
     * recorded, so an answer that is recorded was taken.
     *
     * @throws InboxMessageActionException
     * @throws AgentException When the tenant is not ready, or the handler that owns the action refuses it
     */
    public function performAction(string $actionId, Context $context): InboxMessageActionAnswer
    {
        $this->assertAgentsFeatureIsActive();

        $action = $this->entityManager->findByPrimaryKey(
            InboxMessageActionDefinition::class,
            $actionId,
            $context,
            [
                'message',
                'message.state',
            ],
        );
        if (!$action instanceof InboxMessageActionEntity) {
            throw InboxMessageActionException::actionNotFound($actionId);
        }

        // A cheap early answer; the state the claim acts on is the one it reads under its own lock.
        if ($action->getMessage()->getState()->getTechnicalName() === InboxMessageStateMachine::STATE_DONE) {
            throw InboxMessageActionException::messageAlreadyDone($actionId);
        }

        $targetAgentId = $action->getTargetAgentId();
        if ($targetAgentId === null) {
            return $this->performActionWithItsHandler($action, $context);
        }

        $agent = $this->findAgentToCarryOutTheAction($action, $targetAgentId, $context);
        $performedAt = new DateTimeImmutable();
        try {
            $this->agentService->callRuntimeOfProvisionedTenant(
                // Not retried: the answer leaves the database, so a second attempt would hand it over twice. It is
                // recorded under the claim and kept only once the agent took it.
                fn() => $this->db->transactional(function() use ($action, $agent, $performedAt, $context): void {
                    $this->claimAnswer($action, $performedAt, $context);
                    $this->agentRuntimeClient->publishEvent($agent->getId(), $this->buildChosenActionEvent($action, $performedAt));
                }),
                $context,
            );
        } catch (AgentRuntimeUnavailableException $e) {
            if ($e->isRejection()) {
                throw InboxMessageActionException::agentRefusedTheAnswer($actionId, $agent->getId(), $e->getReportedReason());
            }

            throw InboxMessageActionException::agentRuntimeCannotBeReached($actionId);
        }

        return new InboxMessageActionAnswer($performedAt, null);
    }

    /**
     * Gives an answer to a message another way than through the inbox and records the action it amounted to, without
     * handing anything over: the answer reaches its agent by the way it was given.
     *
     * The message is claimed with the locks an answer in the inbox takes, in the same order, and stays claimed from the
     * check that it has no answer yet until this answer is recorded. An answer in the inbox therefore either comes
     * first, and then this one is not given at all, or waits until this one is recorded and is then refused — and so
     * does a second answer given this way. Whatever `$giveAnswer` waits for holds up every other answer to the message
     * meanwhile, so it must be bounded well within the database's lock wait timeout and must never wait for one of them.
     *
     * @template Answer
     *
     * @param Closure(Closure(string): void): Answer $giveAnswer Gives the answer and passes the technical name of the
     *     action it amounted to, if any, to the closure it receives
     *
     * @return Answer|null What `$giveAnswer` returned, or null when the message was already answered and no answer was given
     *
     * @throws InboxMessageActionException
     */
    public function giveAnswerElsewhere(string $messageId, Closure $giveAnswer, Context $context): mixed
    {
        $this->assertAgentsFeatureIsActive();

        // Not retried like an answer given in the inbox: this answer leaves the database, so a second attempt would give it twice.
        return $this->db->transactional(function() use ($messageId, $giveAnswer, $context): mixed {
            $messageState = $this->lockMessageState($messageId);
            if ($this->lockAnsweredActionIds($messageId) !== []) {
                return null;
            }

            return $giveAnswer(function(string $actionTechnicalName) use ($messageId, $messageState, $context): void {
                // A message that is gone, or left the inbox without an answer, has nothing left to record the answer on.
                if ($messageState === null || $messageState === InboxMessageStateMachine::STATE_DONE) {
                    return;
                }

                $action = $this->entityManager->findOneBy(
                    InboxMessageActionDefinition::class,
                    [
                        'messageId' => $messageId,
                        'technicalName' => $actionTechnicalName,
                    ],
                    $context,
                );
                if (!$action instanceof InboxMessageActionEntity) {
                    return;
                }

                $this->recordAnswer($action, $messageState, new DateTimeImmutable(), $context);
            });
        });
    }

    private function buildChosenActionEvent(InboxMessageActionEntity $action, DateTimeImmutable $performedAt): AgentRuntimeEvent
    {
        return new AgentRuntimeEvent(
            eventType: AgentEventType::InboxActionChosen->value,
            // The action's own id, so an answer whose acknowledgement got lost is taken once when it is given again.
            eventId: $action->getId(),
            occurredAt: $performedAt,
            payload: [
                // Names the answer rather than carrying it: the action's own payload is unbounded JSON the
                // agent wrote, which would outgrow the runtime's event payload and cost the answer its
                // delivery. The agent reads the message and its actions back through the entity tools.
                'inboxMessageId' => $action->getMessageId(),
                'actionId' => $action->getId(),
                'actionTechnicalName' => $action->getTechnicalName(),
            ],
        );
    }

    /**
     * Records the answer, or refuses because this message has already been answered.
     *
     * The actions of one message are alternative answers, so the whole set is claimed at once. Locking them
     * is what makes two operators — or one impatient one with two tabs — start a single run instead of two.
     *
     * @throws InboxMessageActionException
     */
    private function claimAnswer(
        InboxMessageActionEntity $action,
        DateTimeImmutable $performedAt,
        Context $context,
    ): void {
        // Read under the lock, not from the association loaded earlier: somebody closing the message in
        // the meantime would otherwise leave the transition below asking for a way out of a state the
        // message has already left, which the state machine answers by throwing.
        $messageState = $this->lockMessageState($action->getMessageId());
        // A message that is gone took its actions with it, so the answer has nothing left to be given on.
        if ($messageState === null) {
            throw InboxMessageActionException::actionNotFound($action->getId());
        }
        if ($messageState === InboxMessageStateMachine::STATE_DONE) {
            throw InboxMessageActionException::messageAlreadyDone($action->getId());
        }

        $answeredActionIds = $this->lockAnsweredActionIds($action->getMessageId());
        if (in_array($action->getId(), $answeredActionIds, true)) {
            throw InboxMessageActionException::actionAlreadyPerformed($action->getId());
        }

        if ($answeredActionIds !== []) {
            throw InboxMessageActionException::messageAlreadyAnswered($action->getId());
        }

        $this->recordAnswer($action, $messageState, $performedAt, $context);
    }

    /**
     * Only to be called while the message and its answers are locked, with the state read under that lock.
     */
    private function recordAnswer(
        InboxMessageActionEntity $action,
        string $messageState,
        DateTimeImmutable $performedAt,
        Context $context,
    ): void {
        $this->entityManager->update(
            InboxMessageActionDefinition::class,
            [
                [
                    'id' => $action->getId(),
                    'performedAt' => $performedAt,
                    'performedByUserId' => $this->findUserId($context),
                ],
            ],
            $context,
        );

        // Answered is dealt with: the operator has said what should happen, so the message leaves the inbox.
        $this->stateMachineRegistry->transition(
            new Transition(
                InboxMessageDefinition::ENTITY_NAME,
                $action->getMessageId(),
                self::getTransitionToDone($messageState),
                'stateId',
            ),
            $context,
        );
    }

    /**
     * Locks the answers of a message, which every caller takes after the message itself.
     *
     * @return list<string> The ids of the actions that already carry an answer
     */
    private function lockAnsweredActionIds(string $messageId): array
    {
        // Bounded by the answers an agent offered on one message, which it writes by hand.
        return $this->db->fetchFirstColumn(
            'SELECT LOWER(HEX(`id`)) FROM `pickware_ai_inbox_message_action`
                WHERE `message_id` = :messageId AND `performed_at` IS NOT NULL FOR UPDATE',
            ['messageId' => Uuid::fromHexToBytes($messageId)],
        );
    }

    /**
     * Locks the message and answers which state it is in, so nobody moves it while this answer is recorded.
     *
     * The lock is taken on the message row alone: joining the state to read its name in the same statement
     * would lock a row of Shopware's shared state table and serialize transitions of unrelated entities.
     *
     * Answers `null` when the message or its state is gone, which is a different matter from a state that
     * is not `done` and must not be handled as one.
     */
    private function lockMessageState(string $messageId): ?string
    {
        $stateId = $this->db->fetchOne(
            'SELECT `state_id` FROM `pickware_ai_inbox_message` WHERE `id` = :messageId FOR UPDATE',
            ['messageId' => Uuid::fromHexToBytes($messageId)],
        );
        if ($stateId === false) {
            return null;
        }

        $stateTechnicalName = $this->db->fetchOne(
            'SELECT `technical_name` FROM `state_machine_state` WHERE `id` = :stateId',
            ['stateId' => $stateId],
        );

        return $stateTechnicalName === false ? null : $stateTechnicalName;
    }

    // `resolve` only leaves the open state, so a message somebody had claimed needs the other way to done.
    private static function getTransitionToDone(string $messageState): string
    {
        if ($messageState === InboxMessageStateMachine::STATE_IN_PROGRESS) {
            return InboxMessageStateMachine::TRANSITION_COMPLETE;
        }

        return InboxMessageStateMachine::TRANSITION_RESOLVE;
    }

    /**
     * @throws InboxMessageActionException
     * @throws AgentException When the handler that owns the action refuses it
     */
    private function performActionWithItsHandler(InboxMessageActionEntity $action, Context $context): InboxMessageActionAnswer
    {
        $sendingAgentId = $action->getMessage()->getAgentId();
        $actionHandler = $sendingAgentId === null ? null : $this->actionHandlerRegistry->findOwningHandler(
            $sendingAgentId,
            $action->getTechnicalName(),
        );
        // The action's target agent is gone, which leaves an action no handler owns without anybody to carry it out.
        if ($actionHandler === null) {
            throw InboxMessageActionException::actionHasNoAgent($action->getId());
        }

        $result = $actionHandler->performAction($action->getId(), $context);
        $answeredAction = $this->entityManager->getByPrimaryKey(InboxMessageActionDefinition::class, $action->getId(), $context);

        return new InboxMessageActionAnswer($answeredAction->getPerformedAt(), $result);
    }

    /**
     * @throws InboxMessageActionException
     */
    private function findAgentToCarryOutTheAction(InboxMessageActionEntity $action, string $agentId, Context $context): AgentEntity
    {
        $agent = $this->entityManager->findByPrimaryKey(AgentDefinition::class, $agentId, $context);
        if (!$agent instanceof AgentEntity) {
            throw InboxMessageActionException::agentNotFound($action->getId(), $agentId);
        }
        // Refused before the runtime is asked, so the operator learns why instead of a bare refusal.
        if (!$agent->isActive()) {
            throw InboxMessageActionException::agentCannotCarryOutTheAction($action->getId(), $agentId);
        }

        return $agent;
    }

    private function findUserId(Context $context): ?string
    {
        $source = $context->getSource();

        return $source instanceof AdminApiSource ? $source->getUserId() : null;
    }

    /**
     * @throws InboxMessageActionException
     */
    private function assertAgentsFeatureIsActive(): void
    {
        if (!$this->featureFlagService->isActive(AgentsProductionFeatureFlag::NAME)) {
            throw InboxMessageActionException::agentsFeatureIsNotActive();
        }
    }
}
