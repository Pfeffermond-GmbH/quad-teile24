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

use Mcp\Exception\ToolCallException;
use Shopware\Core\Framework\Context;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Exposes the settings a bundle owns to the setting tools, and reads and writes them where the bundle stores them.
 * Expose only settings a merchant changes in the administration: no credentials, bank details or internal state.
 */
#[AutoconfigureTag(self::DI_CONTAINER_TAG)]
interface McpSettingProvider
{
    public const DI_CONTAINER_TAG = 'pickware_ai.mcp.setting_provider';

    /**
     * @return list<McpSetting>
     */
    public function getSettings(): array;

    /**
     * @param ?string $scopeId the sales channel of a setting with scope `sales-channel`, `null` for all sales channels;
     *     the shipping method of a setting with scope `shipping-method`; always `null` for a global setting
     * @return mixed the value that applies to the scope, `null` when the setting is not configured
     */
    public function getValue(McpSetting $setting, ?string $scopeId, Context $context): mixed;

    /**
     * Receives a value that fits the setting's type and an existing scope. Throws a
     * {@see ToolCallException} when the value conflicts with the bundle's other settings.
     *
     * @param ?string $scopeId see {@see self::getValue()}
     */
    public function setValue(McpSetting $setting, mixed $value, ?string $scopeId, Context $context): void;

    /**
     * A provider that stores its settings outside the DAL, such as in the system config, returns none: ACL does not
     * apply there, so a privilege would only widen the role that grants the setting tools.
     *
     * @return list<string> the ACL privileges a user needs to read the settings of this provider
     */
    public function getReadAclPrivileges(): array;

    /**
     * @return list<string> the ACL privileges a user needs to change the settings of this provider
     */
    public function getWriteAclPrivileges(): array;
}
