<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\Setting;

use Shopware\Core\Framework\Context;
use Shopware\Core\System\SystemConfig\SystemConfigService;

/**
 * Settings whose key is their system config key. A setting with scope `sales-channel` falls back to the value for all
 * sales channels, like in the administration.
 */
abstract class AbstractSystemConfigMcpSettingProvider implements McpSettingProvider
{
    public function __construct(
        private readonly SystemConfigService $systemConfigService,
    ) {}

    public function getValue(McpSetting $setting, ?string $scopeId, Context $context): mixed
    {
        return $this->systemConfigService->get($setting->key, $scopeId);
    }

    public function setValue(McpSetting $setting, mixed $value, ?string $scopeId, Context $context): void
    {
        $this->systemConfigService->set($setting->key, $value, $scopeId);
    }

    public function getReadAclPrivileges(): array
    {
        return [];
    }

    public function getWriteAclPrivileges(): array
    {
        return [];
    }
}
