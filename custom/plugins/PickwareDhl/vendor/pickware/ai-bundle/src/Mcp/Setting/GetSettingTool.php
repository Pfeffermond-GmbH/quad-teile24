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

use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Schema\ToolAnnotations;
use Pickware\AiBundle\Mcp\ShopwareContextResolver;
use Pickware\AiBundle\Mcp\Tool\AclPrivilegeRequiringMcpTool;
use Pickware\AiBundle\Mcp\Tool\HiddenFromPickwareAiAgent;
use Pickware\AiBundle\Mcp\Tool\McpToolFeatureFlags;

#[McpTool(
    name: 'get_setting',
    title: 'Get setting',
    description: 'Reads one Pickware setting (DE: Einstellung) a merchant can change in the administration, by its key, which `find_settings` finds. Returns its current `value` with its `label`, `description`, `type` and the allowed `options` with their labels, `entityName`, minimum or maximum, and whether it applies to all sales channels, per sales channel or per shipping method (`scope`). A `null` value means the setting is not configured and its `defaultValue` applies. A setting of type `secret`, such as a password or an API key, comes without its value: it cannot be read or changed through tools. Change a setting with `set_setting`.',
    annotations: new ToolAnnotations(
        title: 'Get setting',
        readOnlyHint: true,
        destructiveHint: false,
        idempotentHint: true,
        openWorldHint: false,
    ),
)]
#[HiddenFromPickwareAiAgent]
#[McpToolFeatureFlags(allOf: [McpSettingToolsDevFeatureFlag::NAME])]
class GetSettingTool implements AclPrivilegeRequiringMcpTool
{
    public function __construct(
        private readonly McpSettingService $settingService,
        private readonly ShopwareContextResolver $contextResolver,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(
        #[Schema(description: 'The key of the setting, as `find_settings` lists it.')]
        string $key,
        #[Schema(description: 'Optional ID of a sales channel whose value to read for a setting with scope `sales-channel`, falling back to its value for all sales channels.')]
        ?string $salesChannelId = null,
        #[Schema(description: 'ID of the shipping method whose value to read; required for a setting with scope `shipping-method`, not allowed otherwise.')]
        ?string $shippingMethodId = null,
    ): array {
        $setting = $this->settingService->getSetting($key);
        if ($setting->type === McpSettingType::Secret) {
            return $setting->describe();
        }

        return [
            ...$setting->describe(),
            'value' => $this->settingService->getValue($key, $salesChannelId, $shippingMethodId, $this->contextResolver->getContext()),
        ];
    }

    public function getRequiredAclPrivileges(): array
    {
        return $this->settingService->getReadAclPrivileges();
    }
}
