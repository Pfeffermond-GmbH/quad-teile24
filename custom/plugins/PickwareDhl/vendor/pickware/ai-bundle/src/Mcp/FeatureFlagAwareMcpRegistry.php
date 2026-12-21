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

use Mcp\Capability\RegistryInterface;
use Pickware\AiBundle\Mcp\McpSdkCompatibility\Sdk05FeatureFlagAwareMcpRegistry;
use Pickware\AiBundle\Mcp\McpSdkCompatibility\Sdk06FeatureFlagAwareMcpRegistry;
use Pickware\AiBundle\Mcp\McpSdkCompatibility\Sdk09FeatureFlagAwareMcpRegistry;
use Pickware\AiBundle\Mcp\McpSdkCompatibility\SdkFeatureFlagAwareMcpRegistry;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

if (method_exists(RegistryInterface::class, 'publishesListChanges')) {
    require_once __DIR__ . '/McpSdkCompatibility/Sdk06FeatureFlagAwareMcpRegistry.php';
    require_once __DIR__ . '/McpSdkCompatibility/Sdk09FeatureFlagAwareMcpRegistry.php';

    class_alias(Sdk09FeatureFlagAwareMcpRegistry::class, SdkFeatureFlagAwareMcpRegistry::class);
} elseif (method_exists(RegistryInterface::class, 'unregisterTool')) {
    require_once __DIR__ . '/McpSdkCompatibility/Sdk06FeatureFlagAwareMcpRegistry.php';

    class_alias(Sdk06FeatureFlagAwareMcpRegistry::class, SdkFeatureFlagAwareMcpRegistry::class);
} else {
    require_once __DIR__ . '/McpSdkCompatibility/Sdk05FeatureFlagAwareMcpRegistry.php';

    class_alias(Sdk05FeatureFlagAwareMcpRegistry::class, SdkFeatureFlagAwareMcpRegistry::class);
}

#[AsAlias('pickware_ai.mcp.registry')]
class FeatureFlagAwareMcpRegistry extends SdkFeatureFlagAwareMcpRegistry implements RegistryInterface {}
