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

use Pickware\AiBundle\Agent\OperatingProfile\AgentOperatingProfileDecisionResult;

interface AgentRuntimeClient
{
    /**
     * @throws AgentRuntimeUnavailableException
     */
    public function registerAgent(AgentRuntimeRegistration $registration): void;

    /**
     * Triggers one run of the agent; a clean return means the runtime accepted the trigger, not
     * that the run succeeded — the run happens asynchronously and reports through the inbox.
     *
     * @throws AgentRuntimeUnavailableException
     */
    public function startRun(string $agentId): void;

    /**
     * Returns cleanly for an agent the runtime does not know, so a deletion that failed half way is finished by asking again.
     *
     * @throws AgentRuntimeUnavailableException
     */
    public function deleteAgent(string $agentId): void;

    /** @return array{running: bool, lastRun: array<string, mixed>|null, emailAddress?: string|null} */
    public function getStatus(string $agentId): array;

    /**
     * Gives the agent a new email address in place of the one it has. The runtime drops every email to the old address
     * from then on, and never hands it out again.
     *
     * @throws AgentRuntimeUnavailableException
     */
    public function rotateEmailAddress(string $agentId): void;

    /**
     * One page of the agent's runs, newest first, as the runtime answered it.
     *
     * A run record is carried on unread: the shop's job is to authenticate the request and to
     * resolve which agent is meant, while the fields of a run are the administration's to render.
     * That also lets the runtime record something new about a run without the shop shipping first.
     *
     * @param int|null $limit The number of runs to read, or null for the runtime's own default
     * @param string|null $before The cursor of a previous page, or null for the newest runs
     *
     * @return array{runs: list<mixed>, nextBefore: string|null} `nextBefore` is the cursor the next
     *     page is read with, and null after the last page
     *
     * @throws AgentRuntimeUnavailableException
     */
    public function listRuns(string $agentId, ?int $limit, ?string $before): array;

    /**
     * One run together with the conversation it was, or null for a run this agent never made or no
     * longer keeps.
     *
     * @return array{run: array<string, mixed>, messages: list<mixed>}|null The messages are in the
     *     UI message shape this shop's administration renders, which the runtime is told in the
     *     API version header
     *
     * @throws AgentRuntimeUnavailableException
     */
    public function getRun(string $agentId, string $runId): ?array;

    /**
     * Tells one agent about something that happened in the shop.
     *
     * Addressed per agent, like a run: the runtime has no view of which agents an event concerns,
     * so the shop decides that and delivers once per recipient.
     *
     * @throws AgentRuntimeUnavailableException
     */
    public function publishEvent(string $agentId, AgentRuntimeEvent $event): void;

    /**
     * @return AgentOperatingProfileDecisionResult|null Null when the runtime knows no such agent or change
     *
     * @throws AgentRuntimeUnavailableException
     */
    public function decideAgentOperatingProfileChange(AgentRuntimeOperatingProfileDecision $decision): ?AgentOperatingProfileDecisionResult;
}
