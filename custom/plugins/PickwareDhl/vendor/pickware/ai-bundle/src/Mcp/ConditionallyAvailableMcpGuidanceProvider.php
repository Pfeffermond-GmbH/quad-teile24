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

/**
 * Guidance whose availability depends on more than feature flags, such as on services another package
 * contributes. It is offered only while both its feature flags and isAvailable() allow it.
 */
interface ConditionallyAvailableMcpGuidanceProvider extends McpGuidanceProviderInterface
{
    public function isAvailable(): bool;
}
