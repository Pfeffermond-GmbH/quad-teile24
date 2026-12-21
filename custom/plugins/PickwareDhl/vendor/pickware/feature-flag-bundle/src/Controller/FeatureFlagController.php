<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\FeatureFlagBundle\Controller;

use Pickware\FeatureFlagBundle\FeatureFlagService;
use Pickware\FeatureFlagBundle\FeatureService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Annotation\Route;

#[AsController]
#[Route(defaults: ['_routeScope' => ['api'], 'auth_required' => false])]
class FeatureFlagController
{
    public function __construct(
        private readonly FeatureFlagService $featureFlagService,
        private readonly FeatureService $featureService,
    ) {}

    #[Route('/api/_action/pickware-feature-flag/list', name: '', methods: ['GET'])]
    public function list(): Response
    {
        return new JsonResponse($this->featureFlagService->getFeatureFlags()->jsonSerialize());
    }

    #[Route('/api/_action/pickware-feature/list', name: 'api.action.pickware-feature.list', methods: ['GET'])]
    public function listFeatures(): Response
    {
        return new JsonResponse((object) $this->featureService->getFeatureStates());
    }
}
