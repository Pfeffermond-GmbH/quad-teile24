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

use Pickware\AiBundle\Agent\FreshSystemConfigValueReader;
use Shopware\Core\System\SystemConfig\SystemConfigService;

class AgentRuntimeTenantPublication
{
    public const SHOP_URL_CONFIG_KEY = 'PickwareAiBundle.config.agentRuntimePublishedShopUrl';
    public const WITH_ENROLMENT_CONFIRMATION_CONFIG_KEY = 'PickwareAiBundle.config.agentRuntimePublishedWithEnrolmentConfirmation';

    public function __construct(
        private readonly SystemConfigService $systemConfigService,
        // Read straight from the database, so a worker that waited on the provisioning lock does not see a pre-publish value.
        private readonly FreshSystemConfigValueReader $configValueReader,
    ) {}

    public function wasPublishedFor(string $shopUrl): bool
    {
        return $this->getPublishedShopUrl() === $shopUrl;
    }

    /**
     * Whether this shop published for an address that is no longer the one it answers on, which
     * makes everything it published — including its identity — belong to another tenant.
     */
    public function isBoundToAnotherAddressThan(string $shopUrl): bool
    {
        $publishedShopUrl = $this->getPublishedShopUrl();

        return $publishedShopUrl !== null && $publishedShopUrl !== $shopUrl;
    }

    /**
     * Whether the last publish came from a version of this bundle that can confirm its tenant enrolment. Until one does,
     * the agents platform keeps the tenant unconfirmed, and any credential of this shop could still take it over.
     */
    public function wasPublishedWithEnrolmentConfirmation(): bool
    {
        return $this->configValueReader->readBool(self::WITH_ENROLMENT_CONFIRMATION_CONFIG_KEY);
    }

    public function record(string $shopUrl): void
    {
        $this->systemConfigService->set(self::SHOP_URL_CONFIG_KEY, $shopUrl);
        $this->systemConfigService->set(self::WITH_ENROLMENT_CONFIRMATION_CONFIG_KEY, true);
    }

    public function forget(): void
    {
        $this->systemConfigService->set(self::SHOP_URL_CONFIG_KEY, null);
        $this->systemConfigService->set(self::WITH_ENROLMENT_CONFIRMATION_CONFIG_KEY, null);
    }

    private function getPublishedShopUrl(): ?string
    {
        $publishedShopUrl = $this->configValueReader->read(self::SHOP_URL_CONFIG_KEY);

        return $publishedShopUrl === '' ? null : $publishedShopUrl;
    }
}
