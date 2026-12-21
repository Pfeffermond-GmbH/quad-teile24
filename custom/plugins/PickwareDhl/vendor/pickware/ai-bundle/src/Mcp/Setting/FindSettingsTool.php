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
use Pickware\AiBundle\Mcp\Tool\AclPrivilegeRequiringMcpTool;
use Pickware\AiBundle\Mcp\Tool\DynamicInputSchemaMcpTool;
use Pickware\AiBundle\Mcp\Tool\HiddenFromPickwareAiAgent;
use Pickware\AiBundle\Mcp\Tool\McpToolFeatureFlags;

#[McpTool(
    name: 'find_settings',
    title: 'Find settings',
    description: 'Lists the Pickware settings (DE: Einstellungen) a merchant can change in the administration, one line each with key, label, type and scope, grouped by area. Without an `area`, returns every area with the labels of its settings: pick the setting that covers the merchant\'s request by its label, whatever the language of the request, then pass its area as `area` to list the keys of the settings of the areas whose name contains it. Use it before `get_setting` whenever you do not know a setting\'s key, and before saying that something cannot be configured. Credentials, such as passwords and API keys, are listed with type `secret`: their values cannot be read or changed through tools.',
    annotations: new ToolAnnotations(
        title: 'Find settings',
        readOnlyHint: true,
        destructiveHint: false,
        idempotentHint: true,
        openWorldHint: false,
    ),
)]
#[HiddenFromPickwareAiAgent]
#[McpToolFeatureFlags(allOf: [McpSettingToolsDevFeatureFlag::NAME])]
class FindSettingsTool implements AclPrivilegeRequiringMcpTool, DynamicInputSchemaMcpTool
{
    public function __construct(
        private readonly McpSettingService $settingService,
    ) {}

    /**
     * @return array<string, string>
     */
    public function __invoke(
        #[Schema(description: 'An area or part of one, such as "WMS > Packing" or "WMS", to list its settings.')]
        ?string $area = null,
    ): array {
        return $this->settingService->findSettings($area);
    }

    /**
     * Names every area in the `area` parameter, so the model sees which areas have settings without a call.
     */
    public function resolveInputSchema(array $inputSchema): array
    {
        $inputSchema['properties']['area']['description'] = "An area or part of one, such as \"WMS > Packing\" or \"WMS\", to list its settings. The areas by settings page, with their number of settings:\n" . $this->settingService->getAreaIndex();

        return $inputSchema;
    }

    public function getRequiredAclPrivileges(): array
    {
        return $this->settingService->getReadAclPrivileges();
    }
}
