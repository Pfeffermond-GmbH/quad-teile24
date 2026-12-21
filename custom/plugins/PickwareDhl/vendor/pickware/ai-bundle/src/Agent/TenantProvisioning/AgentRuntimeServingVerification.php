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

use DateTimeImmutable;
use Pickware\AiBundle\Agent\FreshSystemConfigValueReader;
use Shopware\Core\System\SystemConfig\SystemConfigService;

/**
 * Whether the agents platform is serving what this shop published.
 *
 * The shop cannot know this, only ask — a tenant can be deleted, suspended or rolled onto another
 * generation without the shop being told. So the answer is kept as a verification that expires
 * rather than as a fact that stands until something thinks to clear it: whatever drifts is noticed
 * within one lifetime, and nothing has to predict every way it could drift.
 *
 * Asking and recording happen only inside the provisioning lock. Two `system_config` rows for one
 * key are legal in MySQL — the unique index spans the nullable `sales_channel_id`, which is why the
 * reader has to order rows at all — and a shop writing this from several requests at once would
 * eventually keep updating a row nothing reads. Everything outside the lock reads the standing
 * verification and never writes one.
 */
class AgentRuntimeServingVerification
{
    public const VERIFIED_AT_CONFIG_KEY = 'PickwareAiBundle.config.agentRuntimeServingVerifiedAt';

    // Long enough that provisioning is not re-asked for on every agent write, short enough that a
    // tenant that went away is noticed without anyone reporting it.
    private const TIME_TO_LIVE_IN_SECONDS = 900;

    public function __construct(
        private readonly AgentRuntimeServingPlaneReader $servingPlaneReader,
        private readonly AgentRuntimeTenantPublication $publication,
        private readonly SystemConfigService $systemConfigService,
        private readonly FreshSystemConfigValueReader $configValueReader,
        private readonly int $timeToLiveInSeconds = self::TIME_TO_LIVE_IN_SECONDS,
    ) {}

    /**
     * Asks the serving plane unless a standing verification still answers for it.
     *
     * Only for a caller holding the provisioning lock — this is the method that writes.
     */
    public function isServingWhatThisShopPublished(string $shopUrl): bool
    {
        // Nothing published is not the same as a verification that ran out: there is no answer to
        // ask for, and recording one would record a verification of a publication that never
        // happened.
        if (!$this->publication->wasPublishedFor($shopUrl)) {
            return false;
        }

        if ($this->hasUnexpiredVerification()) {
            return true;
        }

        return $this->askTheServingPlane();
    }

    /**
     * The standing verification alone, for the callers that must not make a request.
     *
     * Agent writes and shop events run on this: a shop event reaches this through a subscriber on
     * order placement, so a request here would put a call to the agents platform inside a
     * merchant's checkout.
     */
    public function wasRecentlyVerifiedFor(string $shopUrl): bool
    {
        return $this->publication->wasPublishedFor($shopUrl) && $this->hasUnexpiredVerification();
    }

    /**
     * Whether the standing verification is still inside its lifetime, saying nothing about whether
     * there is a publication for it to be about.
     */
    private function hasUnexpiredVerification(): bool
    {
        $verifiedAt = $this->configValueReader->read(self::VERIFIED_AT_CONFIG_KEY);
        if ($verifiedAt === '') {
            return false;
        }

        $verifiedAtTimestamp = strtotime($verifiedAt);
        if ($verifiedAtTimestamp === false) {
            return false;
        }

        // A verification dated in the future is not trusted either: a clock that moved would
        // otherwise make every further verification unreachable, and asking again costs one request.
        $ageInSeconds = time() - $verifiedAtTimestamp;

        return $ageInSeconds >= 0 && $ageInSeconds < $this->timeToLiveInSeconds;
    }

    public function remember(): void
    {
        $this->systemConfigService->set(
            self::VERIFIED_AT_CONFIG_KEY,
            (new DateTimeImmutable())->format(DATE_ATOM),
        );
    }

    public function forget(): void
    {
        $this->systemConfigService->set(self::VERIFIED_AT_CONFIG_KEY, null);
    }

    private function askTheServingPlane(): bool
    {
        try {
            $isServing = $this->servingPlaneReader->read();
        } catch (AgentRuntimeTenantNotProvisionedException) {
            return false;
        }

        if (!$isServing) {
            return false;
        }

        $this->remember();

        return true;
    }
}
