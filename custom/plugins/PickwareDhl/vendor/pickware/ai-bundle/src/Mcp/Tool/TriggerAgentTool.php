<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\Tool;

use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;
use Pickware\AiBundle\Agent\AgentException;
use Pickware\AiBundle\Agent\AgentService;
use Pickware\AiBundle\Agent\AgentsProductionFeatureFlag;
use Pickware\AiBundle\Agent\PickwareAgentReservedException;
use Pickware\AiBundle\Mcp\ShopwareContextResolver;
use Shopware\Core\Framework\Uuid\Uuid;
use Throwable;

#[McpTool(
    name: 'trigger_agent',
    title: 'Start an agent run',
    description: 'Starts a run of an existing custom Pickware AI agent right now, independently of its schedule. The agent must already be configured in the shop and switched on. The run happens in the background; its result reaches the user through the Pickware AI inbox, not through this tool.',
    annotations: new ToolAnnotations(
        title: 'Start an agent run',
        readOnlyHint: false,
        destructiveHint: false,
        idempotentHint: false,
        openWorldHint: false,
    ),
)]
// An unattended run must not start further runs: agents triggering each other is a loop the
// shop never asked for and nobody is watching.
#[HiddenFromPickwareAiAgent]
#[McpToolFeatureFlags(allOf: [AgentsProductionFeatureFlag::NAME])]
class TriggerAgentTool implements AclPrivilegeRequiringMcpTool
{
    public function __construct(
        private readonly AgentService $agentService,
        private readonly ShopwareContextResolver $contextResolver,
    ) {}

    /**
     * @return array{agentId: string, status: string}
     */
    public function __invoke(
        #[Schema(
            description: 'ID of the agent to run.',
            pattern: Uuid::VALID_PATTERN,
        )]
        string $agentId,
    ): array {
        try {
            $this->agentService->startRun($agentId, $this->contextResolver->getContext());

            return [
                'agentId' => $agentId,
                'status' => 'started',
            ];
        } catch (AgentException | PickwareAgentReservedException $e) {
            throw new ToolCallException($e->getMessage(), 0, $e);
        } catch (Throwable $e) {
            throw new ToolCallException(sprintf('Unable to start a run of the agent with ID "%s".', $agentId), 0, $e);
        }
    }

    /**
     * @return list<string>
     */
    public function getRequiredAclPrivileges(): array
    {
        return ['pickware_ai_agent:read'];
    }
}
