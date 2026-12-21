<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent\TenantProvisioning;

use Pickware\AiBundle\Agent\TenantProvisioning\Message\ProvisionAgentRuntimeTenantMessage;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use Symfony\Component\Messenger\MessageBusInterface;

// Public, so the plugin installer can let an updated shop publish its tenant configuration once more.
#[Autoconfigure(public: true)]
class AgentRuntimeTenantProvisioningEnqueuer
{
    public function __construct(
        private readonly AgentRuntimeTenantProvisioningPreconditions $preconditions,
        private readonly AgentRuntimeTenantProvisioner $agentRuntimeTenantProvisioner,
        private readonly MessageBusInterface $messageBus,
    ) {}

    public function enqueueIfNeeded(): void
    {
        $provisionableShopUrl = $this->preconditions->resolveOwnShopUrl();
        if ($provisionableShopUrl === null) {
            return;
        }

        // Checked here as well as in the handler so a shop that is already provisioned does not enqueue a message on every agent it creates.
        if ($this->agentRuntimeTenantProvisioner->isProvisioned($provisionableShopUrl)) {
            return;
        }

        $this->messageBus->dispatch(new ProvisionAgentRuntimeTenantMessage($provisionableShopUrl));
    }
}
