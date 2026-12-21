<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent\OperatingProfile;

enum AgentOperatingProfileChangeType: string
{
    case Proposal = 'proposal';
    case ChatDraft = 'chatDraft';

    /**
     * @return list<AgentOperatingProfileDecision>
     */
    public function getAllowedDecisions(): array
    {
        return match ($this) {
            self::Proposal => [
                AgentOperatingProfileDecision::Apply,
                AgentOperatingProfileDecision::Decline,
                AgentOperatingProfileDecision::Defer,
            ],
            self::ChatDraft => [
                AgentOperatingProfileDecision::Apply,
                AgentOperatingProfileDecision::Discard,
            ],
        };
    }
}
