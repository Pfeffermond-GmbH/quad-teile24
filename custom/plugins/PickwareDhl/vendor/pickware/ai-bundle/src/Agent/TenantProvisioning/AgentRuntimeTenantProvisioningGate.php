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

use RuntimeException;
use Shopware\Core\Framework\Context;

/**
 * The way in for everything that needs this shop's tenant to exist before it can talk to the agent
 * runtime. A tenant is provisioned lazily, so writing an agent and starting a run provision here first.
 */
class AgentRuntimeTenantProvisioningGate
{
    public function __construct(
        private readonly AgentRuntimeTenantProvisioningPreconditions $preconditions,
        private readonly AgentRuntimeTenantProvisioner $agentRuntimeTenantProvisioner,
        private readonly AgentRuntimeTenantProvisioningEnqueuer $enqueuer,
    ) {}

    /**
     * Forgets that this shop's tenant was provisioned, so the next caller provisions it again.
     *
     * The one thing retrying the same request cannot fix: a runtime that no longer knows this shop
     * answers every further request the same way until the shop publishes its configuration anew.
     */
    public function forgetProvisionedTenant(): void
    {
        $this->agentRuntimeTenantProvisioner->forgetProvisioning();
    }

    /**
     * @throws AgentRuntimeTenantNotProvisionedException
     * @throws RuntimeException When publishing the configuration is refused by the agents platform
     */
    public function ensureTenantIsProvisioned(Context $context): void
    {
        $shopUrl = $this->preconditions->resolveOwnShopUrl();
        if ($shopUrl === null) {
            // A shop that cannot own a tenant has nothing to provision. The runtime call the caller makes next names what is missing.
            return;
        }

        try {
            $this->agentRuntimeTenantProvisioner->provisionIfNeeded($shopUrl, $context);
        } catch (AgentRuntimeTenantNotProvisionedException $notProvisioned) {
            // A run that only ran out of the time a merchant's request may take leaves a tenant
            // mid-rollout and nothing else that finishes it. Handing it on to the queued provisioning
            // is what lets the shop converge instead of waiting for a merchant to retry late enough.
            if ($notProvisioned->isTenantStillConverging()) {
                $this->enqueuer->enqueueIfNeeded();
            }

            throw $notProvisioned;
        }
    }
}
