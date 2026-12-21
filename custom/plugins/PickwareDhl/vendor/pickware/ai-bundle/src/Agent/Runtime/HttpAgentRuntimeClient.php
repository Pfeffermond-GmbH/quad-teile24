<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent\Runtime;

use GuzzleHttp\Exception\GuzzleException;
use JsonException;
use Pickware\AiBundle\Agent\AgentRuntimeShopIdentityProvider;
use Pickware\AiBundle\Agent\AgentsHttpClient;
use Pickware\AiBundle\Agent\AgentsRequestSigningException;
use Pickware\AiBundle\Agent\OperatingProfile\AgentOperatingProfileDecisionOutcome;
use Pickware\AiBundle\Agent\OperatingProfile\AgentOperatingProfileDecisionResult;
use Pickware\PhpStandardLibrary\Json\Json;
use Psr\Http\Message\ResponseInterface;
use Shopware\Core\Framework\Uuid\Uuid;
use stdClass;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\HttpFoundation\Response;

#[AsAlias(AgentRuntimeClient::class)]
class HttpAgentRuntimeClient implements AgentRuntimeClient
{
    private const REGISTER_REQUEST_METHOD = 'PUT';
    private const START_RUN_REQUEST_METHOD = 'POST';
    private const READ_REQUEST_METHOD = 'GET';
    private const PUBLISH_EVENT_REQUEST_METHOD = 'POST';
    private const DELETE_REQUEST_METHOD = 'DELETE';
    private const EVENTS_PATH_SUFFIX = '/events';
    private const RUNS_PATH_SUFFIX = '/runs';
    private const ROTATE_EMAIL_ADDRESS_REQUEST_METHOD = 'POST';
    private const EMAIL_ADDRESS_ROTATIONS_PATH_SUFFIX = '/email-address/rotations';
    private const DECIDE_AGENT_OPERATING_PROFILE_CHANGE_REQUEST_METHOD = 'POST';
    private const AGENT_OPERATING_PROFILE_DECISIONS_PATH = '/pickware-agent/decisions';
    private const EMPTY_JSON_OBJECT = '{}';

    // Long enough for the runtime's own messages, short enough that a runaway body cannot become the
    // whole of what a merchant reads.
    private const MAXIMUM_REPORTED_REASON_LENGTH = 500;

    // Read cap for failure-describing bodies: a reason worth repeating fits comfortably, and
    // anything larger must not be pulled into memory just to describe a failure.
    private const MAXIMUM_READ_BODY_BYTES = 8192;
    private const REGISTER_TIMEOUT_IN_SECONDS = 30;

    // A registration the runtime did not refuse is repeated: the tenant script it dispatches to may
    // have been deployed seconds ago and be briefly unreachable, and the registration is a PUT the
    // runtime replaces wholesale, so sending it again cannot register anything twice.
    private const REGISTRATION_RETRY_DELAY_IN_MICROSECONDS = 2_000_000;

    // Retrying happens inside the merchant's own request, so a failure that took its time is not repeated at all.
    private const REGISTRATION_RETRY_BUDGET_IN_SECONDS = 20;

    // The runtime only acknowledges the trigger; the run itself happens asynchronously after the response.
    private const START_RUN_TIMEOUT_IN_SECONDS = 30;

    // The runtime only records an event; nothing is executed while the request is open. An answer to an inbox message is
    // published while its message is claimed, so with the connect phase this has to stay well under MySQL's default
    // lock wait timeout of 50 seconds.
    private const PUBLISH_EVENT_TIMEOUT_IN_SECONDS = 15;

    // A read is answered from the agent object's own storage, so it is quick unless the object has
    // to be woken first.
    private const READ_TIMEOUT_IN_SECONDS = 30;

    // The agent stays locked while the runtime deletes it, so this has to stay well under MySQL's 50 second lock wait timeout.
    private const DELETE_TIMEOUT_IN_SECONDS = 30;

    // The runtime only swaps the address in the tenant object's own storage.
    private const ROTATE_EMAIL_ADDRESS_TIMEOUT_IN_SECONDS = 30;

    // A decision is checked and committed in the agent object's own storage while the request is open. A decision on a
    // proposal keeps its inbox message claimed while it waits, and an answer given in the inbox meanwhile waits for that
    // claim, so with the connect phase this has to stay well under MySQL's default lock wait timeout of 50 seconds.
    private const DECIDE_AGENT_OPERATING_PROFILE_CHANGE_TIMEOUT_IN_SECONDS = 15;

    public function __construct(
        private readonly AgentsHttpClient $agentsHttpClient,
        private readonly AgentRuntimeShopIdentityProvider $identityProvider,
        private readonly string $internalAppUrl,
        private readonly int $registrationRetryDelayInMicroseconds = self::REGISTRATION_RETRY_DELAY_IN_MICROSECONDS,
        private readonly int $registrationRetryBudgetInSeconds = self::REGISTRATION_RETRY_BUDGET_IN_SECONDS,
    ) {}

    public function registerAgent(AgentRuntimeRegistration $registration): void
    {
        $url = $this->buildAgentUrl($registration->agentId);
        // The runtime reads every trigger as an optional capability; an agent that carries none is
        // still run on demand. The empty object keeps a trigger-less agent from encoding as a JSON
        // array, which the runtime would reject.
        $triggers = [];
        if ($registration->scheduleCron !== null) {
            $triggers['schedule'] = ['cron' => $registration->scheduleCron];
        }
        if ($registration->emailTriggerEnabled) {
            // Wire contract with the Pickware AI runtime: it reads an absent `attachments` as true, so the shop always
            // sends it.
            $triggers['email'] = ['attachments' => $registration->emailAttachmentsEnabled];
        }
        $requestBodyFields = [
            'label' => $registration->label,
            'task' => $registration->task,
            'timezone' => $registration->timezone,
            'active' => $registration->active,
            'triggers' => $triggers === [] ? new stdClass() : $triggers,
            'taskTemplateId' => $registration->taskTemplateId,
        ];
        // Wire contract with the Pickware AI runtime: an absent field keeps the credentials it stored for the agent.
        if ($registration->integrationCredentials !== null) {
            $requestBodyFields['integrationCredentials'] = [
                'clientId' => $registration->integrationCredentials->accessKey,
                'clientSecret' => $registration->integrationCredentials->secretAccessKey,
            ];
        }
        $requestBody = Json::stringify($requestBodyFields);

        $failureDescription = sprintf(
            'The agent "%s" could not be registered in the Pickware AI runtime',
            $registration->agentId,
        );
        $retryDeadline = microtime(true) + $this->registrationRetryBudgetInSeconds;
        while (true) {
            try {
                $this->sendAndAssertAccepted(
                    self::REGISTER_REQUEST_METHOD,
                    $url,
                    $requestBody,
                    self::REGISTER_TIMEOUT_IN_SECONDS,
                    $failureDescription,
                );

                return;
            } catch (AgentRuntimeUnavailableException $failure) {
                $isRepeatable = !$failure->isRejection()
                    && microtime(true) + ($this->registrationRetryDelayInMicroseconds / 1_000_000) < $retryDeadline;
                if (!$isRepeatable) {
                    throw $failure;
                }
            }

            usleep($this->registrationRetryDelayInMicroseconds);
        }
    }

    public function startRun(string $agentId): void
    {
        $url = $this->buildAgentUrl($agentId) . self::RUNS_PATH_SUFFIX;

        $failureDescription = sprintf('No run of the agent "%s" could be started', $agentId);

        // The 2xx answer only acknowledges the trigger; a run reports its outcome through the inbox message it sends, and one that dies earlier is visible only on the platform.
        $this->sendAndAssertAccepted(
            self::START_RUN_REQUEST_METHOD,
            $url,
            self::EMPTY_JSON_OBJECT,
            self::START_RUN_TIMEOUT_IN_SECONDS,
            $failureDescription,
        );
    }

    public function deleteAgent(string $agentId): void
    {
        $failureDescription = sprintf('The agent "%s" could not be deleted', $agentId);
        $response = $this->send(
            self::DELETE_REQUEST_METHOD,
            $this->buildAgentUrl($agentId),
            '',
            self::DELETE_TIMEOUT_IN_SECONDS,
            $failureDescription,
        );
        if ($response->getStatusCode() === Response::HTTP_NOT_FOUND) {
            return;
        }
        $this->assertTheRuntimeAccepted($response, $failureDescription);
    }

    public function getStatus(string $agentId): array
    {
        $failureDescription = sprintf('The status of the agent "%s" could not be read', $agentId);
        $response = $this->sendAndAssertAccepted(
            self::READ_REQUEST_METHOD,
            $this->buildAgentUrl($agentId),
            '',
            self::READ_TIMEOUT_IN_SECONDS,
            $failureDescription,
        );

        /** @var array{running: bool, lastRun: array<string, mixed>|null, emailAddress?: string|null} $status */
        $status = $this->decodeAnswer($response, $failureDescription);

        return $status;
    }

    public function rotateEmailAddress(string $agentId): void
    {
        $this->sendAndAssertAccepted(
            self::ROTATE_EMAIL_ADDRESS_REQUEST_METHOD,
            $this->buildAgentUrl($agentId) . self::EMAIL_ADDRESS_ROTATIONS_PATH_SUFFIX,
            self::EMPTY_JSON_OBJECT,
            self::ROTATE_EMAIL_ADDRESS_TIMEOUT_IN_SECONDS,
            sprintf('The email address of the agent "%s" could not be replaced', $agentId),
        );
    }

    /**
     * @return array{runs: list<mixed>, nextBefore: string|null}
     */
    public function listRuns(string $agentId, ?int $limit, ?string $before): array
    {
        $failureDescription = sprintf('The runs of the agent "%s" could not be read', $agentId);
        $response = $this->sendAndAssertAccepted(
            self::READ_REQUEST_METHOD,
            $this->buildRunsUrl($agentId, $limit, $before),
            '',
            self::READ_TIMEOUT_IN_SECONDS,
            $failureDescription,
        );

        /** @var array{runs: list<mixed>, nextBefore: string|null} $runPage */
        $runPage = $this->decodeAnswer($response, $failureDescription);

        return $runPage;
    }

    /**
     * @return array{run: array<string, mixed>, messages: list<mixed>}|null
     */
    public function getRun(string $agentId, string $runId): ?array
    {
        $failureDescription = sprintf(
            'The run "%s" of the agent "%s" could not be read',
            $runId,
            $agentId,
        );
        $response = $this->send(
            self::READ_REQUEST_METHOD,
            $this->buildRunUrl($agentId, $runId),
            '',
            self::READ_TIMEOUT_IN_SECONDS,
            $failureDescription,
        );

        // A run the runtime does not have is an answer rather than a failure: it may have expired,
        // and the agent it belonged to may have been re-created since.
        if ($response->getStatusCode() === Response::HTTP_NOT_FOUND) {
            return null;
        }
        $this->assertTheRuntimeAccepted($response, $failureDescription);

        /** @var array{run: array<string, mixed>, messages: list<mixed>} $runTranscript */
        $runTranscript = $this->decodeAnswer($response, $failureDescription);

        return $runTranscript;
    }

    public function publishEvent(string $agentId, AgentRuntimeEvent $event): void
    {
        $url = $this->buildAgentUrl($agentId) . self::EVENTS_PATH_SUFFIX;
        $requestBody = Json::stringify([
            'eventType' => $event->eventType,
            'eventId' => $event->eventId,
            'occurredAt' => $event->occurredAt->format(DATE_RFC3339),
            'payload' => $event->payload,
        ]);

        $failureDescription = sprintf(
            'The agent event "%s" could not be published to the agent "%s"',
            $event->eventType,
            $agentId,
        );

        $this->sendAndAssertAccepted(
            self::PUBLISH_EVENT_REQUEST_METHOD,
            $url,
            $requestBody,
            self::PUBLISH_EVENT_TIMEOUT_IN_SECONDS,
            $failureDescription,
        );
    }

    public function decideAgentOperatingProfileChange(AgentRuntimeOperatingProfileDecision $decision): ?AgentOperatingProfileDecisionResult
    {
        $failureDescription = sprintf(
            'The decision on a change to the operating profile of the agent "%s" could not be handed to the Pickware AI runtime',
            $decision->getAgentId(),
        );
        $response = $this->send(
            self::DECIDE_AGENT_OPERATING_PROFILE_CHANGE_REQUEST_METHOD,
            $this->buildTenantUrl() . self::AGENT_OPERATING_PROFILE_DECISIONS_PATH,
            Json::stringify([
                'agentId' => $decision->getAgentId(),
                'change' => $decision->getChange()->toArray(),
                'draftRevision' => $decision->getDraftRevision(),
                'decision' => $decision->getDecision()->value,
                'userId' => $decision->getUserId(),
            ]),
            self::DECIDE_AGENT_OPERATING_PROFILE_CHANGE_TIMEOUT_IN_SECONDS,
            $failureDescription,
        );

        // An agent or a change the runtime does not know is an answer rather than a failure.
        if ($response->getStatusCode() === Response::HTTP_NOT_FOUND) {
            return null;
        }
        $this->assertTheRuntimeAccepted($response, $failureDescription);

        return $this->readDecisionResult($response, $failureDescription);
    }

    /**
     * @throws AgentRuntimeUnavailableException
     */
    private function readDecisionResult(ResponseInterface $response, string $failureDescription): AgentOperatingProfileDecisionResult
    {
        try {
            $answer = Json::decodeToArray((string) $response->getBody());
        } catch (JsonException $e) {
            throw new AgentRuntimeUnavailableException(
                sprintf('%s: the runtime answered with something other than JSON.', $failureDescription),
                0,
                $e,
            );
        }
        if (!is_array($answer)) {
            throw new AgentRuntimeUnavailableException(
                sprintf('%s: the runtime answered with something other than a JSON object.', $failureDescription),
            );
        }

        $outcome = is_string($answer['outcome'] ?? null) ? AgentOperatingProfileDecisionOutcome::tryFrom($answer['outcome']) : null;
        $appliedRevision = $answer['appliedRevision'] ?? null;
        $inboxMessageId = $answer['inboxMessageId'] ?? null;
        if (
            $outcome === null
            || !($appliedRevision === null || is_int($appliedRevision))
            || !($inboxMessageId === null || (is_string($inboxMessageId) && Uuid::isValid($inboxMessageId)))
        ) {
            throw new AgentRuntimeUnavailableException(sprintf(
                '%s: the runtime answered with no known outcome, or a revision or inbox message that is not one.',
                $failureDescription,
            ));
        }

        return new AgentOperatingProfileDecisionResult($outcome, $appliedRevision, $inboxMessageId);
    }

    /**
     * The reason the runtime gave, as a sentence to append to the status code.
     *
     * Without it a merchant is told only that "the runtime answered with status code 400" while the
     * reason — which field of the registration it refused, and why — stays in a Worker log they
     * cannot read.
     */
    private function readReportedReason(ResponseInterface $response): ?string
    {
        $bodyPrefix = $response->getBody()->read(self::MAXIMUM_READ_BODY_BYTES + 1);
        if (mb_strlen($bodyPrefix, '8bit') > self::MAXIMUM_READ_BODY_BYTES) {
            return null;
        }

        try {
            $decodedBody = Json::decodeToArray($bodyPrefix);
        } catch (JsonException) {
            return null;
        }

        $reason = $decodedBody['error'] ?? null;
        if (!is_string($reason) || trim($reason) === '') {
            return null;
        }

        return mb_substr(trim($reason), 0, self::MAXIMUM_REPORTED_REASON_LENGTH);
    }

    private function buildRunsUrl(string $agentId, ?int $limit, ?string $before): string
    {
        $url = $this->buildAgentUrl($agentId) . self::RUNS_PATH_SUFFIX;

        // The query string is part of what the request signature covers, so it travels in the URL
        // rather than as a request option: the signature is taken over the URL as it is sent.
        $query = http_build_query(['limit' => $limit, 'before' => $before]);

        return $query === '' ? $url : sprintf('%s?%s', $url, $query);
    }

    private function buildRunUrl(string $agentId, string $runId): string
    {
        return sprintf(
            '%s%s/%s',
            $this->buildAgentUrl($agentId),
            self::RUNS_PATH_SUFFIX,
            rawurlencode($runId),
        );
    }

    /**
     * @return array<string|int, mixed>
     *
     * @throws AgentRuntimeUnavailableException
     */
    private function decodeAnswer(ResponseInterface $response, string $failureDescription): array
    {
        try {
            return Json::decodeToArray((string) $response->getBody());
        } catch (JsonException $e) {
            throw new AgentRuntimeUnavailableException(
                sprintf('%s: the runtime answered with something other than JSON.', $failureDescription),
                0,
                $e,
            );
        }
    }

    private function buildAgentUrl(string $agentId): string
    {
        return sprintf('%s/agents/%s', $this->buildTenantUrl(), rawurlencode($agentId));
    }

    // The one place that knows where this shop's tenant lives on the agents platform.
    private function buildTenantUrl(): string
    {
        return sprintf('%s/api/tenants/%s', rtrim($this->internalAppUrl, '/'), rawurlencode($this->identityProvider->getShopId()));
    }

    /**
     * The answer to a request whose caller has none of its own for a status code that is not a 2xx:
     * anything but a 2xx is reported as a failure. `deleteAgent()`, `getRun()` and `decideAgentOperatingProfileChange()` are
     * the exceptions and send through `send()`, because a 404 is an answer to them rather than a
     * failure.
     *
     * @throws AgentRuntimeUnavailableException
     */
    private function sendAndAssertAccepted(
        string $method,
        string $url,
        string $requestBody,
        int $timeoutInSeconds,
        string $failureDescription,
    ): ResponseInterface {
        $response = $this->send(
            $method,
            $url,
            $requestBody,
            $timeoutInSeconds,
            $failureDescription,
        );
        $this->assertTheRuntimeAccepted($response, $failureDescription);

        return $response;
    }

    /**
     * The runtime's answer, whatever its status code, so that a caller with an answer of its own
     * for one can read it.
     *
     * @throws AgentRuntimeUnavailableException
     */
    private function send(
        string $method,
        string $url,
        string $requestBody,
        int $timeoutInSeconds,
        string $failureDescription,
    ): ResponseInterface {
        if ($this->identityProvider->getShopId() === '') {
            throw new AgentRuntimeUnavailableException(sprintf(
                '%s: this shop is not registered with the Pickware AI agents platform yet.',
                $failureDescription,
            ));
        }

        try {
            $response = $this->agentsHttpClient->sendSignedRequest(
                $method,
                $url,
                $requestBody,
                $timeoutInSeconds,
            );
        } catch (AgentsRequestSigningException $e) {
            throw new AgentRuntimeUnavailableException(
                sprintf('%s: this shop has no signing secret for the Pickware AI agents platform.', $failureDescription),
                0,
                $e,
            );
        } catch (GuzzleException $e) {
            throw new AgentRuntimeUnavailableException(
                sprintf('%s: the runtime could not be reached.', $failureDescription),
                0,
                $e,
            );
        }

        return $response;
    }

    /**
     * @throws AgentRuntimeUnavailableException
     */
    private function assertTheRuntimeAccepted(ResponseInterface $response, string $failureDescription): void
    {
        $statusCode = $response->getStatusCode();
        if ($statusCode >= Response::HTTP_OK && $statusCode < Response::HTTP_MULTIPLE_CHOICES) {
            return;
        }

        $reportedReason = $this->readReportedReason($response);
        $failure = sprintf(
            '%s: the runtime answered with status code %d%s',
            $failureDescription,
            $statusCode,
            $reportedReason === null ? '.' : sprintf(': %s', $reportedReason),
        );

        if ($this->isIdentityRejected($statusCode)) {
            throw AgentRuntimeUnavailableException::rejectedThisShopsIdentity($failure);
        }

        if ($this->isRejected($statusCode)) {
            throw AgentRuntimeUnavailableException::rejectedByTheRuntime($failure, $reportedReason);
        }

        $retryAfter = trim($response->getHeaderLine('Retry-After'));
        if ($statusCode === Response::HTTP_TOO_MANY_REQUESTS && ctype_digit($retryAfter) && (int) $retryAfter > 0) {
            throw AgentRuntimeUnavailableException::askedToRetryLater($failure, (int) $retryAfter);
        }

        throw new AgentRuntimeUnavailableException($failure);
    }

    /**
     * The runtime refused the shop rather than the request: it does not know this shop's tenant, or
     * not the secret it signed with. Only re-publishing the shop's configuration changes that.
     *
     * Deliberately not 403, which the platform sends for exactly one thing: a tenant an operator
     * suspended. Re-publishing that one reactivates it, because a configure generation carries the
     * tenant back to active — so treating it as an identity to repair would have this shop quietly
     * undoing an operator's decision.
     */
    private function isIdentityRejected(int $statusCode): bool
    {
        return $statusCode === Response::HTTP_UNAUTHORIZED;
    }

    /**
     * A refused request stays refused however often it is sent — except when the runtime asked for
     * it to be sent later.
     */
    private function isRejected(int $statusCode): bool
    {
        return $statusCode >= Response::HTTP_BAD_REQUEST
            && $statusCode < Response::HTTP_INTERNAL_SERVER_ERROR
            && $statusCode !== Response::HTTP_TOO_MANY_REQUESTS
            && $statusCode !== Response::HTTP_REQUEST_TIMEOUT;
    }
}
