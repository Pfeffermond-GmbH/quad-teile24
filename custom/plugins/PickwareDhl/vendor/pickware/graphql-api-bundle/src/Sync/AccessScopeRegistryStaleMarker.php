<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\Sync;

use Shopware\Core\System\SystemConfig\SystemConfigService;

/**
 * Global "the access-scope registry might be out of sync with the
 * persisted catalog" flag. Set by lifecycle events that can change the
 * registered scope set (plugin install / activate / update); read at the
 * start of every GraphQL request by {@see AccessScopeRegistrySyncService}.
 *
 * Backed by Shopware's `system_config` so the flag survives kernel
 * restarts, is shared across PHP-FPM workers, and benefits from the
 * built-in tag-based cache.
 */
class AccessScopeRegistryStaleMarker
{
    public const SYSTEM_CONFIG_KEY = 'PickwareGraphqlApiBundle.config.accessScopeRegistryStale';

    public function __construct(
        private readonly SystemConfigService $systemConfigService,
    ) {}

    public function markStale(): void
    {
        $this->systemConfigService->set(self::SYSTEM_CONFIG_KEY, true);
    }

    public function clearStale(): void
    {
        $this->systemConfigService->set(self::SYSTEM_CONFIG_KEY, false);
    }

    public function isStale(): bool
    {
        return (bool) $this->systemConfigService->get(self::SYSTEM_CONFIG_KEY);
    }
}
