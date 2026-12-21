<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Attribution;

use Pickware\AuditLogBundle\Attribution\Attribution;
use Pickware\AuditLogBundle\Attribution\AttributionContributor;
use Pickware\AuditLogBundle\Attribution\Via;
use Shopware\Core\Framework\Context;
use Symfony\Component\HttpFoundation\Request;

class ChatAttributionContributor implements AttributionContributor
{
    public function contribute(Attribution $attribution, Request $request, Context $context): Attribution
    {
        $activity = PickwareAiActivity::fromRequest($request);
        if ($activity?->getChatSessionId() === null) {
            return $attribution;
        }

        $agentId = $activity->getChatAgentId();
        if ($agentId === null) {
            return $attribution->withVia(new Via(PickwareAiAttributionType::CHAT, null));
        }

        return $attribution->withVia(new Via(PickwareAiAttributionType::AGENT, $agentId));
    }
}
