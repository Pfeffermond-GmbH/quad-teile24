<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent;

use Closure;
use DateTimeZone;
use Pickware\AiBundle\Agent\EmailTrigger\AgentEmailTriggerFeatureFlagService;
use Pickware\AiBundle\Agent\Model\AgentDefinition;
use Pickware\AiBundle\Agent\Model\AgentEntity;
use Pickware\AiBundle\Agent\Runtime\AgentRuntimeClient;
use Pickware\AiBundle\Agent\Runtime\AgentRuntimeRegistration;
use Pickware\AiBundle\Agent\Runtime\AgentRuntimeUnavailableException;
use Pickware\AiBundle\Agent\TenantProvisioning\AgentRuntimeTenantNotProvisionedException;
use Pickware\AiBundle\Agent\TenantProvisioning\AgentRuntimeTenantProvisioningGate;
use Pickware\AiBundle\AgentEvent\AgentEventCatalog;
use Pickware\DalBundle\EntityManager;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Pickware\PhpStandardLibrary\Collection\Set;
use RuntimeException;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\User\UserDefinition;
use Shopware\Core\System\User\UserEntity;
use Throwable;

class AgentService
{
    public const CRON_EXPRESSION_PATTERN = '^[0-9A-Za-z*,/-]+( [0-9A-Za-z*,/-]+){4}$';
    private const FALLBACK_TIMEZONE = 'UTC';

    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly AgentRuntimeClient $agentRuntimeClient,
        private readonly AgentRuntimeTenantProvisioningGate $tenantProvisioningGate,
        private readonly FeatureFlagService $featureFlagService,
        private readonly AgentEventCatalog $agentEventCatalog,
        private readonly AgentIntegrationProvisioner $agentIntegrationProvisioner,
        private readonly AgentEmailTriggerFeatureFlagService $agentEmailTriggerFeatureFlagService,
    ) {}

    /**
     * @throws AgentException
     * @throws PickwareAgentReservedException
     */
    public function setAgent(AgentConfiguration $configuration, Context $context): AgentWriteResult
    {
        $this->assertAgentsFeatureIsActive();
        $eventTypes = $this->readEventTypes($configuration);
        $this->assertIsNotThePickwareAgent($configuration->agentId);
        $previouslyReadAgent = $this->entityManager->findByPrimaryKey(AgentDefinition::class, $configuration->agentId, $context);
        if ($configuration->taskTemplateId !== null) {
            $this->assertTaskTemplateIsUnchanged($configuration, $previouslyReadAgent);
        }

        $result = $this->callRuntimeOfProvisionedTenant(
            fn() => $this->runWithIssuedIntegration(
                $configuration->agentId,
                match (true) {
                    $previouslyReadAgent === null => fn() => $this->agentIntegrationProvisioner->provision($configuration->label, $context),
                    $previouslyReadAgent->getIntegrationId() === null => fn() => $this->agentIntegrationProvisioner
                        ->provisionSucceedingSharedIntegration($configuration->label, $context),
                    default => null,
                },
                fn(?AgentIntegration $issuedIntegration) => $this->entityManager->runInTransactionWithRetry(
                    function() use ($configuration, $eventTypes, $issuedIntegration, $context): ?AgentWriteResult {
                        // For a new agent this only takes a gap lock: two overlapping creations then deadlock on the
                        // insert, and the retry reads the agent the other one created.
                        $this->entityManager->lockPessimistically(AgentDefinition::class, ['id' => $configuration->agentId], $context);
                        $knownAgent = $this->entityManager->findByPrimaryKey(AgentDefinition::class, $configuration->agentId, $context);
                        if ($issuedIntegration === null && $knownAgent?->getIntegrationId() === null) {
                            return null;
                        }
                        $this->assertTaskTemplateIsUnchanged($configuration, $knownAgent);

                        // Switching an agent on or off is its own decision (see setActivation), so changing an agent's
                        // configuration keeps its activation and only a new agent starts switched on.
                        return $this->writeAgent(
                            $configuration,
                            $eventTypes,
                            $knownAgent?->isActive() ?? true,
                            $knownAgent,
                            $issuedIntegration,
                            $context,
                        );
                    },
                ),
                $context,
            ),
            $context,
        );

        // Deleted concurrently after it was first read with an integration of its own: issue one now.
        return $result ?? $this->setAgent($configuration, $context);
    }

    /**
     * @param list<string> $eventTypes
     *
     * @throws AgentException
     */
    private function writeAgent(
        AgentConfiguration $configuration,
        array $eventTypes,
        bool $active,
        ?AgentEntity $knownAgent,
        ?AgentIntegration $issuedIntegration,
        Context $context,
    ): AgentWriteResult {
        $agentId = $configuration->agentId;
        $timezone = $configuration->getTimezone() ?? $knownAgent?->getTimezone() ?? $this->getTimezoneOfCreatingUser($context);
        $taskTemplateId = $knownAgent !== null ? $knownAgent->getTaskTemplateId() : $configuration->taskTemplateId;
        // While email triggers are switched off, a definition cannot change them, so switching them on again brings back
        // the agents that had one.
        $isEmailTriggerFeatureActive = $this->agentEmailTriggerFeatureFlagService->isAgentEmailTriggerFeatureActive();
        $requestedEmailTrigger = $isEmailTriggerFeatureActive ? $configuration->emailTriggerEnabled : null;
        $emailTriggerEnabled = $requestedEmailTrigger ?? $knownAgent?->isEmailTriggerEnabled() ?? false;
        $requestedEmailAttachments = $isEmailTriggerFeatureActive ? $configuration->emailAttachmentsEnabled : null;
        // A new agent drafted in a chat cannot set it, so it gets the attachments of the emails it is reachable by.
        $emailAttachmentsEnabled = $requestedEmailAttachments ?? $knownAgent?->isEmailAttachmentsEnabled() ?? $emailTriggerEnabled;
        $registration = $this->buildRuntimeRegistration(
            $agentId,
            $configuration,
            $timezone,
            $active,
            $emailTriggerEnabled,
            $emailAttachmentsEnabled,
            $taskTemplateId,
        );
        $agentPayload = [
            'id' => $agentId,
            'label' => $configuration->label,
            'task' => $configuration->task,
            'taskTemplateId' => $taskTemplateId,
            'timezone' => $timezone,
            'scheduleCron' => $configuration->cronExpression,
            'eventTypes' => $eventTypes,
            'emailTriggerEnabled' => $emailTriggerEnabled,
            'emailAttachmentsEnabled' => $emailAttachmentsEnabled,
            'active' => $active,
        ];

        $issuedIntegrationPayload = null;
        if ($knownAgent === null || $knownAgent->getIntegrationId() === null) {
            if ($issuedIntegration !== null) {
                $registration = $registration->withIntegrationCredentials($issuedIntegration->getCredentials());
                $issuedIntegrationPayload = [
                    'id' => $agentId,
                    'integrationId' => $issuedIntegration->getIntegrationId(),
                    'aclRoleId' => $issuedIntegration->getAclRoleId(),
                ];
            }
        } elseif ($knownAgent->getLabel()->jsonSerialize() !== $configuration->label->jsonSerialize()) {
            $this->agentIntegrationProvisioner->rename(
                $knownAgent->getIntegrationId(),
                $knownAgent->getAclRoleId(),
                $configuration->label,
                $context,
            );
        }

        // Registered before the commit, so a failed registration rolls the write back; a commit that fails afterwards
        // leaves the runtime with credentials of an integration that runWithIssuedIntegration() then removes.
        $this->entityManager->upsert(AgentDefinition::class, [$agentPayload], $context);
        $this->registerInRuntime($registration);
        // Referenced only after the registration: the runtime verifies the credentials by minting a token, which
        // updates the integration row, and the foreign key check of the reference would lock that row until commit.
        if ($issuedIntegrationPayload !== null) {
            $this->entityManager->update(AgentDefinition::class, [$issuedIntegrationPayload], $context);
        }

        return new AgentWriteResult(
            $agentId,
            $knownAgent !== null ? AgentWriteStatus::Updated : AgentWriteStatus::Created,
            $timezone,
            $active,
        );
    }

    /**
     * Switches an agent on or off, leaving the rest of its stored configuration as it is.
     *
     * @throws AgentException
     * @throws PickwareAgentReservedException
     */
    public function setActivation(string $agentId, bool $active, Context $context): void
    {
        $this->getOperableAgentById($agentId, $context);
        $this->callRuntimeOfProvisionedTenant(
            fn() => $this->entityManager->runInTransactionWithRetry(function() use ($agentId, $active, $context): void {
                $this->lockExistingAgent($agentId, $context);
                $agent = $this->getOperableAgentById($agentId, $context);

                // Written through the same path as any other change to an agent, because the runtime has to
                // learn that it must stop or resume running this one. Its stored subscriptions go back
                // unvalidated: a topic whose bundle was uninstalled must not keep its agent switched on.
                $this->writeAgent(
                    AgentConfiguration::fromStoredAgent($agent),
                    $agent->getEventTypes(),
                    $active,
                    $agent,
                    null,
                    $context,
                );
            }),
            $context,
        );
    }

    /**
     * Changes whether an agent receives the attachments of the emails that start it, leaving the rest of its stored
     * configuration as it is.
     *
     * @throws AgentException
     * @throws PickwareAgentReservedException
     */
    public function setEmailAttachments(string $agentId, bool $emailAttachmentsEnabled, Context $context): void
    {
        $this->getOperableAgentById($agentId, $context);
        $this->callRuntimeOfProvisionedTenant(
            fn() => $this->entityManager->runInTransactionWithRetry(function() use ($agentId, $emailAttachmentsEnabled, $context): void {
                $this->lockExistingAgent($agentId, $context);
                $agent = $this->getOperableAgentById($agentId, $context);

                $this->writeAgent(
                    AgentConfiguration::fromStoredAgent($agent)->withEmailAttachmentsEnabled($emailAttachmentsEnabled),
                    $agent->getEventTypes(),
                    $agent->isActive(),
                    $agent,
                    null,
                    $context,
                );
            }),
            $context,
        );
    }

    /**
     * Gives an agent that still calls with the shared integration one of its own; one that has it keeps it.
     *
     * @throws AgentException
     * @throws PickwareAgentReservedException
     */
    public function provisionOwnIntegration(string $agentId, Context $context): void
    {
        $previouslyReadAgent = $this->getOperableAgentById($agentId, $context);
        if ($previouslyReadAgent->getIntegrationId() !== null) {
            return;
        }

        $this->callRuntimeOfProvisionedTenant(
            fn() => $this->runWithIssuedIntegration(
                $agentId,
                fn() => $this->agentIntegrationProvisioner->provisionSucceedingSharedIntegration($previouslyReadAgent->getLabel(), $context),
                fn(?AgentIntegration $issuedIntegration) => $this->entityManager->runInTransactionWithRetry(
                    function() use ($agentId, $issuedIntegration, $context): void {
                        $this->lockExistingAgent($agentId, $context);
                        $agent = $this->getOperableAgentById($agentId, $context);
                        if ($agent->getIntegrationId() !== null) {
                            return;
                        }

                        $this->writeAgent(
                            AgentConfiguration::fromStoredAgent($agent),
                            $agent->getEventTypes(),
                            $agent->isActive(),
                            $agent,
                            $issuedIntegration,
                            $context,
                        );
                    },
                ),
                $context,
            ),
            $context,
        );
    }

    /**
     * @throws AgentException
     * @throws PickwareAgentReservedException
     */
    public function deleteAgent(string $agentId, Context $context): void
    {
        $this->getOperableAgentById($agentId, $context);
        $this->callRuntimeOfProvisionedTenant(
            fn() => $this->entityManager->runInTransactionWithRetry(function() use ($agentId, $context): void {
                $this->lockExistingAgent($agentId, $context);
                $agent = $this->getOperableAgentById($agentId, $context);
                $this->deleteInRuntime($agentId);
                // System scope instead of a role privilege: a role allowed to delete agents could do so through the sync API, which never tells the runtime.
                $context->scope(
                    Context::SYSTEM_SCOPE,
                    fn(Context $systemContext) => $this->entityManager->delete(AgentDefinition::class, [$agentId], $systemContext),
                );
                if ($agent->getIntegrationId() !== null) {
                    $this->agentIntegrationProvisioner->remove($agent->getIntegrationId(), $agent->getAclRoleId(), $context);
                }
            }),
            $context,
        );
    }

    /**
     * @throws AgentException
     * @throws PickwareAgentReservedException
     */
    public function startRun(string $agentId, Context $context): void
    {
        $agent = $this->getOperableAgentById($agentId, $context);
        if (!$agent->isActive()) {
            throw AgentException::agentIsSwitchedOff($agentId);
        }

        try {
            $this->callRuntimeOfProvisionedTenant(fn() => $this->agentRuntimeClient->startRun($agentId), $context);
        } catch (AgentRuntimeUnavailableException $e) {
            throw AgentException::runNotStarted($agentId, $e);
        }
    }

    /**
     * Gives the agent a new email address in place of the one it has, which stops working at once and for good. The
     * shop keeps neither address: the agent's status reports the current one.
     *
     * @throws AgentException
     * @throws PickwareAgentReservedException
     */
    public function rotateEmailAddress(string $agentId, Context $context): void
    {
        $agent = $this->getOperableAgentById($agentId, $context);
        if (!$this->agentEmailTriggerFeatureFlagService->isAgentEmailTriggerFeatureActive()) {
            throw AgentException::emailTriggerIsNotAvailable($agentId);
        }
        if (!$agent->isEmailTriggerEnabled()) {
            throw AgentException::emailTriggerIsOff($agentId);
        }

        try {
            $this->callRuntimeOfProvisionedTenant(
                fn() => $this->agentRuntimeClient->rotateEmailAddress($agentId),
                $context,
            );
        } catch (AgentRuntimeUnavailableException $e) {
            if ($e->isRejection()) {
                throw AgentException::emailAddressReplacementRejected($agentId, $e);
            }

            throw AgentException::emailAddressNotReplaced($agentId, $e);
        }
    }

    /**
     * The way in for every request that changes something in this shop's tenant of the runtime. The tenant is
     * provisioned lazily, which is what lets the first agent of a shop be registered at all, and a tenant the runtime
     * no longer knows is only provisioned again by the next request that takes this way.
     *
     * The tenant is forgotten after `$runtimeCall` has returned, so a transaction it runs in has been rolled back by then
     * and cannot take the forgetting with it.
     *
     * @template RuntimeAnswer
     *
     * @param Closure(): RuntimeAnswer $runtimeCall
     *
     * @return RuntimeAnswer
     *
     * @throws AgentException When the tenant is not ready for the request
     * @throws AgentRuntimeUnavailableException When the runtime failed the request for any other reason
     */
    public function callRuntimeOfProvisionedTenant(Closure $runtimeCall, Context $context): mixed
    {
        $this->provisionTenant($context);

        try {
            return $runtimeCall();
        } catch (AgentRuntimeUnavailableException $e) {
            if (!$e->isIdentityRejection()) {
                throw $e;
            }

            // The shop holds a tenant the runtime no longer knows — a tenant deleted on the platform, or a secret it
            // was re-provisioned away from. Repeating the request is refused the same way until the shop publishes
            // its configuration anew, so the marker that keeps it from doing that has to go.
            $this->tenantProvisioningGate->forgetProvisionedTenant();

            throw AgentException::runtimeIsStillBeingSetUp($e);
        }
    }

    /** @return array{running: bool, lastRun: array<string, mixed>|null, emailAddress?: string|null} */
    public function getStatus(string $agentId, Context $context): array
    {
        $this->getAgentById($agentId, $context);

        try {
            return $this->agentRuntimeClient->getStatus($agentId);
        } catch (AgentRuntimeUnavailableException $e) {
            throw AgentException::statusNotRead($agentId, $e);
        }
    }

    /**
     * One page of the agent's runs, newest first.
     *
     * @param int|null $limit The number of runs to read, or null for the runtime's own default
     * @param string|null $before The cursor of a previous page, or null for the newest runs
     *
     * @return array{runs: list<mixed>, nextBefore: string|null}
     *
     * @throws AgentException
     */
    public function listRuns(string $agentId, ?int $limit, ?string $before, Context $context): array
    {
        $this->getAgentById($agentId, $context);

        try {
            return $this->agentRuntimeClient->listRuns($agentId, $limit, $before);
        } catch (AgentRuntimeUnavailableException $e) {
            throw AgentException::runsNotRead($agentId, $e);
        }
    }

    /**
     * One run of the agent with its transcript.
     *
     * @return array{run: array<string, mixed>, messages: list<mixed>}
     *
     * @throws AgentException
     */
    public function getRun(string $agentId, string $runId, Context $context): array
    {
        $this->getAgentById($agentId, $context);

        try {
            $runTranscript = $this->agentRuntimeClient->getRun($agentId, $runId);
        } catch (AgentRuntimeUnavailableException $e) {
            throw AgentException::runNotRead($agentId, $runId, $e);
        }

        if ($runTranscript === null) {
            throw AgentException::runNotFound($agentId, $runId);
        }

        return $runTranscript;
    }

    /**
     * The runtime authenticates an issued integration before it accepts it, so it is committed before `$write` and removed when unused.
     *
     * @template WriteResult
     *
     * @param (Closure(): AgentIntegration)|null $issueIntegration null when the agent already has an integration of its own
     * @param Closure(?AgentIntegration): WriteResult $write
     *
     * @return WriteResult
     */
    private function runWithIssuedIntegration(
        string $agentId,
        ?Closure $issueIntegration,
        Closure $write,
        Context $context,
    ): mixed {
        if ($issueIntegration === null) {
            return $write(null);
        }

        $issuedIntegration = $issueIntegration();
        try {
            $result = $write($issuedIntegration);
        } catch (Throwable $writeFailure) {
            $this->removeIssuedIntegration($issuedIntegration, $context);

            throw $writeFailure;
        }

        $agent = $this->entityManager->findByPrimaryKey(AgentDefinition::class, $agentId, $context);
        if ($agent?->getIntegrationId() !== $issuedIntegration->getIntegrationId()) {
            $this->removeIssuedIntegration($issuedIntegration, $context);
        }

        return $result;
    }

    private function removeIssuedIntegration(AgentIntegration $issuedIntegration, Context $context): void
    {
        try {
            $this->agentIntegrationProvisioner->remove(
                $issuedIntegration->getIntegrationId(),
                $issuedIntegration->getAclRoleId(),
                $context,
            );
        } catch (Throwable) {
            // Cleanup only: the failure that got us here is the one worth reporting.
            return;
        }
    }

    /**
     * The schedule is optional — every agent is run on demand — but the timezone is not: it is also
     * the clock every run reads calendar dates and relative periods in.
     *
     * @throws AgentException
     */
    private function buildRuntimeRegistration(
        string $agentId,
        AgentConfiguration $configuration,
        string $timezone,
        bool $active,
        bool $emailTriggerEnabled,
        bool $emailAttachmentsEnabled,
        ?string $taskTemplateId,
    ): AgentRuntimeRegistration {
        // Rejects the fixed UTC offsets DateTimeZone also accepts, because those drift away from their
        // local time at the next daylight saving change.
        if (!in_array($timezone, DateTimeZone::listIdentifiers(), true)) {
            throw AgentException::invalidTimezone();
        }

        if ($configuration->cronExpression !== null) {
            // The D modifier keeps a trailing newline from passing the pattern's `$`, which the JSON schema
            // validator that reads the same pattern would not accept either.
            if (preg_match(sprintf('~%s~D', self::CRON_EXPRESSION_PATTERN), $configuration->cronExpression) !== 1) {
                throw AgentException::scheduleNeedsCronExpression();
            }
        }

        return new AgentRuntimeRegistration(
            $agentId,
            $configuration->label,
            $configuration->task,
            $timezone,
            $active,
            $configuration->cronExpression,
            // Not gated by the production flags: the runtime checks those against the license when an email arrives, so
            // a lapsed license keeps the trigger registered and a renewed one takes emails again. Only the development
            // flag is invisible to the runtime.
            $emailTriggerEnabled && $this->featureFlagService->isActive(AgentEmailTriggerDevFeatureFlag::NAME),
            $emailAttachmentsEnabled,
            $taskTemplateId,
            null,
        );
    }

    /**
     * Read in the system scope, because creating an agent does not require the privilege to read users.
     */
    private function getTimezoneOfCreatingUser(Context $context): string
    {
        $source = $context->getSource();
        $userId = $source instanceof AdminApiSource ? $source->getUserId() : null;
        if ($userId === null) {
            return self::FALLBACK_TIMEZONE;
        }

        /** @var UserEntity $user */
        $user = $context->scope(
            Context::SYSTEM_SCOPE,
            fn(Context $systemContext) => $this->entityManager->getByPrimaryKey(UserDefinition::class, $userId, $systemContext),
        );

        return $user->getTimeZone();
    }

    /**
     * Rejected rather than ignored: an unknown event type would silently subscribe the agent to nothing.
     *
     * @return list<string>
     *
     * @throws AgentException
     */
    private function readEventTypes(AgentConfiguration $configuration): array
    {
        $eventTypes = new Set();
        foreach ($configuration->eventTypes as $eventType) {
            if (!$this->agentEventCatalog->isSubscribable($eventType)) {
                throw AgentException::unknownShopEvent($eventType, $this->agentEventCatalog->subscribableEventTypes());
            }

            $eventTypes->add($eventType);
        }

        return $eventTypes->toArray();
    }

    private function assertTaskTemplateIsUnchanged(AgentConfiguration $configuration, ?AgentEntity $knownAgent): void
    {
        if (
            $knownAgent !== null
            && $configuration->taskTemplateId !== null
            && $configuration->taskTemplateId !== $knownAgent->getTaskTemplateId()
        ) {
            throw AgentException::taskTemplateIsFixed(
                $knownAgent->getId(),
                $knownAgent->getTaskTemplateId(),
                $configuration->taskTemplateId,
            );
        }
    }

    /**
     * @throws AgentException
     */
    private function provisionTenant(Context $context): void
    {
        try {
            $this->tenantProvisioningGate->ensureTenantIsProvisioned($context);
        } catch (AgentRuntimeTenantNotProvisionedException $e) {
            throw AgentException::runtimeIsStillBeingSetUp($e);
        } catch (RuntimeException $e) {
            // Provisioning and the platform client report a refusal as a plain runtime exception carrying the status code.
            throw AgentException::runtimeSetupFailed($e);
        }
    }

    /**
     * @throws AgentException
     */
    private function registerInRuntime(AgentRuntimeRegistration $registration): void
    {
        try {
            $this->agentRuntimeClient->registerAgent($registration);
        } catch (AgentRuntimeUnavailableException $e) {
            if ($e->isIdentityRejection()) {
                throw $e;
            }

            if ($e->isRejection()) {
                throw AgentException::agentRegistrationRejected($registration->agentId, $e);
            }

            throw AgentException::agentNotRegistered($registration->agentId, $e);
        }
    }

    /**
     * A plain read after the lock may still see an agent a concurrent deletion has removed, so the lock decides.
     *
     * @throws AgentException
     */
    private function lockExistingAgent(string $agentId, Context $context): void
    {
        if ($this->entityManager->lockPessimistically(AgentDefinition::class, ['id' => $agentId], $context) === []) {
            throw AgentException::agentNotFound($agentId);
        }
    }

    /**
     * @throws AgentException
     */
    private function deleteInRuntime(string $agentId): void
    {
        try {
            $this->agentRuntimeClient->deleteAgent($agentId);
        } catch (AgentRuntimeUnavailableException $e) {
            if ($e->isIdentityRejection()) {
                throw $e;
            }

            if ($e->isRejection()) {
                throw AgentException::agentDeletionRejected($agentId, $e);
            }

            throw AgentException::agentNotDeleted($agentId, $e);
        }
    }

    /**
     * Guarded here and not only at the tools calling this service, so a future unguarded caller
     * cannot operate agents while the feature is switched off.
     *
     * @throws AgentException
     */
    private function assertAgentsFeatureIsActive(): void
    {
        if (!$this->featureFlagService->isActive(AgentsProductionFeatureFlag::NAME)) {
            throw AgentException::agentsFeatureIsNotActive();
        }
    }

    /**
     * @throws AgentException
     */
    private function getAgentById(string $agentId, Context $context): AgentEntity
    {
        $this->assertAgentsFeatureIsActive();
        $agent = $this->entityManager->findByPrimaryKey(AgentDefinition::class, $agentId, $context);
        if ($agent === null) {
            throw AgentException::agentNotFound($agentId);
        }

        return $agent;
    }

    /**
     * @throws AgentException
     * @throws PickwareAgentReservedException
     */
    private function getOperableAgentById(string $agentId, Context $context): AgentEntity
    {
        $agent = $this->getAgentById($agentId, $context);
        $this->assertIsNotThePickwareAgent($agent->getId());

        return $agent;
    }

    /**
     * Pickware runs its own agent, so this shop may read it but never change, switch or start it.
     *
     * @throws PickwareAgentReservedException
     */
    private function assertIsNotThePickwareAgent(string $agentId): void
    {
        if (mb_strtolower($agentId) === Uuid::fromBytesToHex(AgentDefinition::PICKWARE_AGENT_ID_BIN)) {
            throw PickwareAgentReservedException::pickwareAgentIsReserved($agentId);
        }
    }
}
