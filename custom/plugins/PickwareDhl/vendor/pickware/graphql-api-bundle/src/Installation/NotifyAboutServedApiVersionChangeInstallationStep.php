<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\Installation;

use Pickware\FeatureFlagBundle\FeatureFlagService;
use Pickware\GraphqlApiBundle\ApiToken\ApiTokenUsage;
use Pickware\GraphqlApiBundle\PickwareGraphqlCloudTransportProdFeatureFlag;
use Pickware\GraphqlApiBundle\Version\SupportedGraphQlApiVersion;
use Shopware\Core\Framework\Context;
use Shopware\Core\System\SystemConfig\SystemConfigService;

class NotifyAboutServedApiVersionChangeInstallationStep
{
    public const SERVED_API_VERSION_CONFIG_KEY = 'PickwareGraphqlApiBundle.config.servedOnPremisesApiVersion';
    private const RECENT_TOKEN_USAGE_DAYS = 30;

    public function __construct(
        private readonly SystemConfigService $systemConfigService,
        private readonly FeatureFlagService $featureFlagService,
        private readonly ApiTokenUsage $apiTokenUsage,
        private readonly ServedApiVersionChangeNotifier $servedApiVersionChangeNotifier,
    ) {}

    public function execute(Context $context): void
    {
        $servedVersion = SupportedGraphQlApiVersion::newestCut();
        $previouslyServedVersion = $this->systemConfigService->getString(self::SERVED_API_VERSION_CONFIG_KEY);
        if ($previouslyServedVersion === $servedVersion->value) {
            return;
        }

        if (
            $previouslyServedVersion !== ''
            && !$this->featureFlagService->isActive(PickwareGraphqlCloudTransportProdFeatureFlag::NAME)
            && $this->apiTokenUsage->wasAnyNonSupportTokenUsedWithinDays(self::RECENT_TOKEN_USAGE_DAYS)
        ) {
            $this->servedApiVersionChangeNotifier->notify($servedVersion, $context);
        }
        $this->systemConfigService->set(self::SERVED_API_VERSION_CONFIG_KEY, $servedVersion->value);
    }
}
