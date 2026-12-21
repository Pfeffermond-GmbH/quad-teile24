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

use Pickware\AiBundle\Agent\AgentRuntimeIntegrationProvisioner;
use Pickware\AiBundle\Agent\AgentRuntimeShopIdentityProvider;
use Pickware\AiBundle\Agent\AgentsProductionFeatureFlag;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Pickware\LockingBundle\Lock\LockException;
use Pickware\LockingBundle\Lock\LockHandler;
use Pickware\LockingBundle\Lock\LockHandlerFactory;
use Pickware\LockingBundle\Lock\StaticLockIdProvider;
use RuntimeException;
use Shopware\Core\Framework\Context;

class AgentRuntimeTenantProvisioner
{
    private const LOCK_ID = 'pickware-ai-agent-runtime-tenant-provisioning';
    private const LOCK_TIME_TO_LIVE_IN_SECONDS = 60;

    private readonly LockHandler $lockHandler;

    public function __construct(
        private readonly AgentRuntimeIntegrationProvisioner $integrationProvisioner,
        private readonly AgentRuntimeShopIdentityProvider $identityProvider,
        private readonly AgentRuntimeTenantConfigurationPublisher $configurationPublisher,
        private readonly AgentRuntimeTenantPublication $publication,
        private readonly AgentRuntimeServingVerification $servingVerification,
        private readonly FeatureFlagService $featureFlagService,
        LockHandlerFactory $lockHandlerFactory,
    ) {
        $this->lockHandler = $lockHandlerFactory->createLockHandler(
            lockMaxTimeToLiveInSeconds: self::LOCK_TIME_TO_LIVE_IN_SECONDS,
        );
    }

    public function isProvisioned(string $shopUrl): bool
    {
        return $this->identityProvider->hasIdentity()
            && $this->publication->wasPublishedWithEnrolmentConfirmation()
            && $this->servingVerification->wasRecentlyVerifiedFor($shopUrl);
    }

    public function hasReachableRuntime(string $shopUrl): bool
    {
        return $this->identityProvider->hasIdentity() && $this->publication->wasPublishedFor($shopUrl);
    }

    public function forgetProvisioning(): void
    {
        $this->servingVerification->forget();
        $this->publication->forget();
    }

    /**
     * @throws AgentRuntimeTenantNotProvisionedException
     * @throws RuntimeException When publishing the configuration is refused by the agents platform
     */
    public function provisionIfNeeded(string $shopUrl, Context $context): void
    {
        if (!$this->featureFlagService->isActive(AgentsProductionFeatureFlag::NAME)) {
            return;
        }

        if ($this->isProvisioned($shopUrl)) {
            return;
        }

        try {
            $this->lockHandler->lockPessimistically(
                new StaticLockIdProvider(self::LOCK_ID),
                function() use ($shopUrl, $context): void {
                    if (
                        $this->identityProvider->hasIdentity()
                        && $this->publication->wasPublishedWithEnrolmentConfirmation()
                        && $this->servingVerification->isServingWhatThisShopPublished($shopUrl)
                    ) {
                        return;
                    }

                    $this->abandonAnIdentityBoundToAnotherAddress($shopUrl);
                    $this->identityProvider->mintMissingSigningSecret();
                    $credentials = $this->integrationProvisioner->provision($context);
                    $this->configurationPublisher->publish(
                        $shopUrl,
                        $credentials,
                        $this->identityProvider->getPreviousSigningSecret(),
                    );
                    $this->identityProvider->forgetPreviousSigningSecret();
                    $this->publication->record($shopUrl);
                    $this->servingVerification->remember();
                },
            );
        } catch (LockException $lockFailure) {
            throw AgentRuntimeTenantNotProvisionedException::tenantIsStillConverging(
                'Another process of this shop is currently setting up its Pickware AI runtime.',
                $lockFailure,
            );
        }
    }

    private function abandonAnIdentityBoundToAnotherAddress(string $shopUrl): void
    {
        if (!$this->publication->isBoundToAnotherAddressThan($shopUrl)) {
            return;
        }

        $this->identityProvider->forgetIdentity();
        $this->publication->forget();
        $this->servingVerification->forget();
    }
}
