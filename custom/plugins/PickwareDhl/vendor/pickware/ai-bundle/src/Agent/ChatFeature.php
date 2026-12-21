<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent;

use Pickware\AiBundle\PickwareAiBundle;
use Pickware\FeatureFlagBundle\AbstractFeature;
use Pickware\FeatureFlagBundle\FeatureFlagService;

class ChatFeature extends AbstractFeature
{
    public const NAME = 'Chat';

    public function __construct()
    {
        parent::__construct(PickwareAiBundle::FEATURE_PACKAGE_NAME, self::NAME);
    }

    public function isActive(FeatureFlagService $featureFlagService): bool
    {
        return $featureFlagService->isActive(ChatProductionFeatureFlag::NAME);
    }
}
