<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

/** Unlike the authenticated OAuth grant, the untrusted agent header only affects which tools are offered. */
#[Exclude]
readonly class McpCaller
{
    public function __construct(
        private bool $isAgentCaller,
        private bool $actsForAgent,
        private ?McpOAuthAccess $oauthAccess = null,
    ) {}

    public function getOAuthAccess(): ?McpOAuthAccess
    {
        return $this->oauthAccess;
    }

    /**
     * Calls with an agent's integration or names an agent in the header.
     */
    public function isAgentCaller(): bool
    {
        return $this->isAgentCaller;
    }

    /**
     * Calls for one agent that its integration identifies: an integration of the agent's own, or the shared one
     * naming the agent in the header.
     */
    public function actsForAgent(): bool
    {
        return $this->actsForAgent;
    }
}
