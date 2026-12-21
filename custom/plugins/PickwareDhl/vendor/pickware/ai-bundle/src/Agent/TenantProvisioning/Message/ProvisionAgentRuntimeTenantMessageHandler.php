<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent\TenantProvisioning\Message;

use Pickware\AiBundle\Agent\TenantProvisioning\AgentRuntimeTenantProvisioner;
use Pickware\AiBundle\Agent\TenantProvisioning\AgentRuntimeTenantProvisioningPreconditions;
use Shopware\Core\Framework\Context;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(handles: ProvisionAgentRuntimeTenantMessage::class)]
class ProvisionAgentRuntimeTenantMessageHandler
{
    public function __construct(
        private readonly AgentRuntimeTenantProvisioner $agentRuntimeTenantProvisioner,
        private readonly AgentRuntimeTenantProvisioningPreconditions $preconditions,
    ) {}

    public function __invoke(ProvisionAgentRuntimeTenantMessage $message): void
    {
        // Asked again at delivery time rather than trusted from the message: the feature may have
        // been switched off since it was enqueued, and the queue outlives an address change, which
        // would otherwise provision for an address this shop no longer answers on and abandon the
        // identity the current address just established.
        if (!$this->preconditions->answersOn($message->getShopUrl())) {
            return;
        }

        $provisionableShopUrl = $this->preconditions->resolveOwnShopUrl();
        if ($provisionableShopUrl === null) {
            return;
        }

        // Runs in the default context: there is no user behind a queued message whose privileges could be checked against the write.
        $this->agentRuntimeTenantProvisioner->provisionIfNeeded(
            $provisionableShopUrl,
            Context::createDefaultContext(),
        );
    }
}
