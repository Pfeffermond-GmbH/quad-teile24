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

enum McpSettingType: string
{
    case Boolean = 'boolean';
    case Integer = 'integer';
    case Number = 'number';
    case Text = 'text';
    case Time = 'time';
    case SingleSelect = 'single-select';
    case MultiSelect = 'multi-select';
    case EntityReference = 'entity-reference';
    case EntityReferenceList = 'entity-reference-list';
    // A structured value whose shape the setting's description defines and whose provider validates it
    case Json = 'json';
    // A credential, such as a password or an API key, whose value the tools neither read nor change
    case Secret = 'secret';
}
