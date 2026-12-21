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
    name: 'set_agent_activation',
    title: 'Switch an agent on or off',
    description: 'Switches an existing custom Pickware AI agent on or off without changing its configuration.',
    annotations: new ToolAnnotations(
        title: 'Switch an agent on or off',
        readOnlyHint: false,
        destructiveHint: false,
        idempotentHint: true,
        openWorldHint: false,
    ),
)]
// An unattended run must not switch the agents of the shop it is running in on or off — including
// itself.
#[HiddenFromPickwareAiAgent]
#[McpToolFeatureFlags(allOf: [AgentsProductionFeatureFlag::NAME])]
class SetAgentActivationTool implements AclPrivilegeRequiringMcpTool
{
    public function __construct(
        private readonly AgentService $agentService,
        private readonly ShopwareContextResolver $contextResolver,
    ) {}

    /**
     * @return array{agentId: string, active: bool}
     */
    public function __invoke(
        #[Schema(
            description: 'ID of the agent to switch on or off.',
            pattern: Uuid::VALID_PATTERN,
        )]
        string $agentId,
        #[Schema(description: 'true switches the agent on, false switches it off.')]
        bool $active,
    ): array {
        try {
            $this->agentService->setActivation($agentId, $active, $this->contextResolver->getContext());

            return [
                'agentId' => $agentId,
                'active' => $active,
            ];
        } catch (AgentException | PickwareAgentReservedException $e) {
            throw new ToolCallException($e->getMessage(), 0, $e);
        } catch (Throwable $e) {
            throw new ToolCallException(
                sprintf('Unable to switch the agent with ID "%s" %s.', $agentId, $active ? 'on' : 'off'),
                0,
                $e,
            );
        }
    }

    /**
     * @return list<string>
     */
    public function getRequiredAclPrivileges(): array
    {
        return [
            'pickware_ai_agent:read',
            'pickware_ai_agent:update',
        ];
    }
}
