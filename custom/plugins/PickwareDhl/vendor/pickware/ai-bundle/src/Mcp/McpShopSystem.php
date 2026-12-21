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

// The values are a wire contract with pickware/pickware-ai, renaming one breaks it
enum McpShopSystem: string
{
    case Shopware6 = 'shopware6';
    case Shopify = 'shopify';
}
