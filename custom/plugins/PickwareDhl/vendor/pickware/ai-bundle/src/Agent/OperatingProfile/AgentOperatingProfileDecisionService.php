<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent\OperatingProfile;

use Closure;
use Pickware\AiBundle\Agent\AgentException;
use Pickware\AiBundle\Agent\AgentService;
use Pickware\AiBundle\Agent\AgentsProductionFeatureFlag;
use Pickware\AiBundle\Agent\Model\AgentDefinition;
use Pickware\AiBundle\Agent\Runtime\AgentRuntimeClient;
use Pickware\AiBundle\Agent\Runtime\AgentRuntimeOperatingProfileDecision;
use Pickware\AiBundle\Agent\Runtime\AgentRuntimeUnavailableException;
use Pickware\AiBundle\Inbox\InboxMessageActionHandler;
use Pickware\AiBundle\Inbox\InboxMessageActionPerformer;
use Pickware\AiBundle\Inbox\Model\InboxMessageActionDefinition;
use Pickware\AiBundle\Inbox\Model\InboxMessageDefinition;
use Pickware\DalBundle\EntityManager;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Pickware\ShopwareExtensionsBundle\Context\ContextExtension;
use Pickware\ValidationBundle\JsonSchema;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;

class AgentOperatingProfileDecisionService implements InboxMessageActionHandler
{
    // The actions the runtime posts a proposal with, one per decision it can take in the inbox.
    private const APPLY_ACTION_TECHNICAL_NAME = 'apply-operating-profile-change';
    private const DECLINE_ACTION_TECHNICAL_NAME = 'decline-operating-profile-change';
    private const DEFER_ACTION_TECHNICAL_NAME = 'defer-operating-profile-change';
    private const DECISIONS_BY_ACTION_TECHNICAL_NAME = [
        self::APPLY_ACTION_TECHNICAL_NAME => AgentOperatingProfileDecision::Apply,
        self::DECLINE_ACTION_TECHNICAL_NAME => AgentOperatingProfileDecision::Decline,
        self::DEFER_ACTION_TECHNICAL_NAME => AgentOperatingProfileDecision::Defer,
    ];

    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly AgentRuntimeClient $agentRuntimeClient,
        private readonly AgentService $agentService,
        private readonly InboxMessageActionPerformer $inboxMessageActionPerformer,
        private readonly FeatureFlagService $featureFlagService,
    ) {}

    /**
     * Decides the change a card shows, which may be a draft of a proposal its inbox message does not describe.
     *
     * @throws AgentException
     */
    public function decide(
        string $agentId,
        AgentOperatingProfileChange $change,
        int $draftRevision,
        AgentOperatingProfileDecision $decision,
        Context $context,
    ): AgentOperatingProfileDecisionResult {
        $agentOperatingProfileProposalMessageId = null;
        if ($change->getType() === AgentOperatingProfileChangeType::Proposal) {
            $agentOperatingProfileProposalMessageId = $this->entityManager->findOneBy(
                InboxMessageDefinition::class,
                [
                    'agentId' => Uuid::fromBytesToHex(AgentDefinition::PICKWARE_AGENT_ID_BIN),
                    'runId' => $change->getReferenceId(),
                ],
                $context,
            )?->getId();
        }

        return $this->decideChange(
            $agentId,
            $change,
            $draftRevision,
            $decision,
            $agentOperatingProfileProposalMessageId,
            $context,
        );
    }

    public function ownsAction(string $sendingAgentId, string $actionTechnicalName): bool
    {
        return $sendingAgentId === Uuid::fromBytesToHex(AgentDefinition::PICKWARE_AGENT_ID_BIN)
            && array_key_exists($actionTechnicalName, self::DECISIONS_BY_ACTION_TECHNICAL_NAME);
    }

    public function getPayloadJsonSchema(): JsonSchema
    {
        return JsonSchema::createFromFile(__DIR__ . '/agent-operating-profile-decision-action-payload.schema.json');
    }

    /**
     * Decides the proposal as its inbox message posted it.
     *
     * @throws AgentException
     */
    public function performAction(string $actionId, Context $context): AgentOperatingProfileDecisionResult
    {
        $action = $this->entityManager->getByPrimaryKey(InboxMessageActionDefinition::class, $actionId, $context);
        /** @var array{agentId: string, pickwareAgentRunId: string, draftRevision: int} $payload */
        $payload = $action->getPayload();

        return $this->decideChange(
            $payload['agentId'],
            new AgentOperatingProfileChange(AgentOperatingProfileChangeType::Proposal, $payload['pickwareAgentRunId']),
            $payload['draftRevision'],
            self::DECISIONS_BY_ACTION_TECHNICAL_NAME[$action->getTechnicalName()],
            $action->getMessageId(),
            $context,
        );
    }

    /**
     * @throws AgentException
     */
    private function decideChange(
        string $agentId,
        AgentOperatingProfileChange $change,
        int $draftRevision,
        AgentOperatingProfileDecision $decision,
        ?string $agentOperatingProfileProposalMessageId,
        Context $context,
    ): AgentOperatingProfileDecisionResult {
        $this->assertAgentsFeatureIsActive();
        $userId = ContextExtension::findUserId($context);
        if ($userId === null) {
            throw AgentException::agentOperatingProfileDecisionNeedsUser();
        }
        if (!in_array($decision, $change->getType()->getAllowedDecisions(), true)) {
            throw AgentException::agentOperatingProfileDecisionDoesNotFitChange($change->getType(), $decision);
        }
        $agent = $this->entityManager->findByPrimaryKey(AgentDefinition::class, $agentId, $context);
        if ($agent === null) {
            throw AgentException::agentNotFound($agentId);
        }
        if ($agent->getId() === Uuid::fromBytesToHex(AgentDefinition::PICKWARE_AGENT_ID_BIN)) {
            throw AgentException::agentOperatingProfileDecisionOnPickwareAgent($agent->getId());
        }

        $runtimeDecision = new AgentRuntimeOperatingProfileDecision($agent->getId(), $change, $draftRevision, $decision, $userId);
        try {
            return $this->agentService->callRuntimeOfProvisionedTenant(
                function() use ($runtimeDecision, $agentOperatingProfileProposalMessageId, $context): AgentOperatingProfileDecisionResult {
                    if ($agentOperatingProfileProposalMessageId === null) {
                        return $this->sendDecision($runtimeDecision);
                    }

                    return $this->sendDecisionOnAgentOperatingProfileProposal(
                        $runtimeDecision,
                        $agentOperatingProfileProposalMessageId,
                        $context,
                    );
                },
                $context,
            );
        } catch (AgentRuntimeUnavailableException $e) {
            throw AgentException::runtimeIsUnavailable($e);
        }
    }

    /**
     * @throws AgentException
     * @throws AgentRuntimeUnavailableException
     */
    private function sendDecisionOnAgentOperatingProfileProposal(
        AgentRuntimeOperatingProfileDecision $runtimeDecision,
        string $agentOperatingProfileProposalMessageId,
        Context $context,
    ): AgentOperatingProfileDecisionResult {
        // The runtime acts on the first decision it gets, so the card and the inbox take turns on the message: an
        // answer given in the inbox first is on its way to the runtime already and leaves nothing to decide here.
        $result = $this->inboxMessageActionPerformer->giveAnswerElsewhere(
            $agentOperatingProfileProposalMessageId,
            function(Closure $recordAnswer) use ($runtimeDecision, $agentOperatingProfileProposalMessageId): AgentOperatingProfileDecisionResult {
                $result = $this->sendDecision($runtimeDecision);
                $answeringActionTechnicalName = self::findAnsweringActionTechnicalName($result);
                if (
                    $answeringActionTechnicalName !== null
                    && $result->getInboxMessageId() === $agentOperatingProfileProposalMessageId
                ) {
                    $recordAnswer($answeringActionTechnicalName);
                }

                return $result;
            },
            $context,
        );

        return $result ?? new AgentOperatingProfileDecisionResult(
            AgentOperatingProfileDecisionOutcome::NotOpen,
            null,
            $agentOperatingProfileProposalMessageId,
        );
    }

    /**
     * @throws AgentException
     * @throws AgentRuntimeUnavailableException
     */
    private function sendDecision(AgentRuntimeOperatingProfileDecision $runtimeDecision): AgentOperatingProfileDecisionResult
    {
        $result = $this->agentRuntimeClient->decideAgentOperatingProfileChange($runtimeDecision);
        if ($result === null) {
            throw AgentException::agentOperatingProfileChangeNotFound($runtimeDecision->getAgentId());
        }

        return $result;
    }

    // The runtime already has the decision, so the answer is recorded on the action matching what it did with it.
    private static function findAnsweringActionTechnicalName(AgentOperatingProfileDecisionResult $result): ?string
    {
        return match ($result->getOutcome()) {
            AgentOperatingProfileDecisionOutcome::Applied => self::APPLY_ACTION_TECHNICAL_NAME,
            AgentOperatingProfileDecisionOutcome::Declined => self::DECLINE_ACTION_TECHNICAL_NAME,
            AgentOperatingProfileDecisionOutcome::Deferred => self::DEFER_ACTION_TECHNICAL_NAME,
            default => null,
        };
    }

    /**
     * @throws AgentException
     */
    private function assertAgentsFeatureIsActive(): void
    {
        if (!$this->featureFlagService->isActive(AgentsProductionFeatureFlag::NAME)) {
            throw AgentException::agentsFeatureIsNotActive();
        }
    }
}
