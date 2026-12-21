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

class McpGuidanceAvailabilityService
{
    public function __construct(
        private readonly McpGuidanceFeatureFlagService $guidanceFeatureFlagService,
        private readonly PickwareAiAgentVisibility $agentVisibility,
        private readonly McpAgentResolver $agentResolver,
    ) {}

    /**
     * @template Key of array-key
     * @param array<Key, McpGuidanceProviderInterface> $guidanceProviders
     * @return array<Key, McpGuidanceProviderInterface>
     */
    public function filterAvailableGuidanceProviders(array $guidanceProviders): array
    {
        $caller = $this->agentResolver->getCaller();

        return array_filter(
            $guidanceProviders,
            fn(McpGuidanceProviderInterface $guidanceProvider): bool => $this->isGuidanceProviderAvailable($guidanceProvider, $caller),
        );
    }

    private function isGuidanceProviderAvailable(McpGuidanceProviderInterface $guidanceProvider, McpCaller $caller): bool
    {
        return $this->guidanceFeatureFlagService->isGuidanceProviderEnabled($guidanceProvider)
            && $this->agentVisibility->isVisibleToCaller($guidanceProvider::class, $caller)
            && (!($guidanceProvider instanceof ConditionallyAvailableMcpGuidanceProvider) || $guidanceProvider->isAvailable());
    }
}
