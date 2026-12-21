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
    name: 'set_setting',
    title: 'Set setting',
    description: 'Changes one Pickware setting by its key, which `find_settings` finds; read the setting with `get_setting` first to learn its allowed values and current value. The value is rejected unless it fits the setting\'s `type`, `options`, minimum and maximum, and an entity reference must name an existing entity by its ID. `null` resets a nullable setting to its default. Without a sales channel ID, the value applies to all sales channels; with one, only to that sales channel, which only settings with scope `sales-channel` allow; for those that are `nullable`, `null` makes the sales channel use the value for all sales channels again unless their description says otherwise, and the others say in their description how to do that, if at all. A sales channel whose value is `null` uses the value for all sales channels: read that value before a relative change for it. A setting with scope `shipping-method` needs the ID of the shipping method. A setting of type `secret` cannot be changed through tools. Returns the previous value.',
    annotations: new ToolAnnotations(
        title: 'Set setting',
        readOnlyHint: false,
        destructiveHint: false,
        idempotentHint: true,
        openWorldHint: false,
    ),
)]
#[HiddenFromPickwareAiAgent]
#[McpToolFeatureFlags(allOf: [McpSettingToolsDevFeatureFlag::NAME])]
class SetSettingTool implements AclPrivilegeRequiringMcpTool
{
    public function __construct(
        private readonly McpSettingService $settingService,
        private readonly ShopwareContextResolver $contextResolver,
    ) {}

    /**
     * @return array{key: string, previousValue: mixed, value: mixed}
     */
    #[Schema(properties: [
        'value' => [
            'description' => 'The new value: a boolean, number, string, list, object, or null, as the setting\'s `type` requires. A `json` setting takes the whole list or object in the shape its description defines.',
            'type' => [
                'boolean',
                'number',
                'string',
                'array',
                'object',
                'null',
            ],
        ],
    ])]
    public function __invoke(
        #[Schema(description: 'The key of the setting, as `find_settings` lists it.')]
        string $key,
        mixed $value,
        #[Schema(description: 'Optional ID of the sales channel to change the setting for; omit it to change the value for all sales channels.')]
        ?string $salesChannelId = null,
        #[Schema(description: 'ID of the shipping method to change the setting for; required for a setting with scope `shipping-method`, not allowed otherwise.')]
        ?string $shippingMethodId = null,
    ): array {
        return $this->settingService->setValue($key, $value, $salesChannelId, $shippingMethodId, $this->contextResolver->getContext());
    }

    public function getRequiredAclPrivileges(): array
    {
        return $this->settingService->getWriteAclPrivileges();
    }
}
