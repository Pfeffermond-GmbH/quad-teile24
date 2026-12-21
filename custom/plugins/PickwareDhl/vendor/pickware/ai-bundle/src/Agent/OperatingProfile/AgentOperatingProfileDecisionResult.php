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

use JsonSerializable;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
readonly class AgentOperatingProfileDecisionResult implements JsonSerializable
{
    public function __construct(
        private AgentOperatingProfileDecisionOutcome $outcome,
        // The revision of the operating profile an applied change created.
        private ?int $appliedRevision,
        // The inbox message that posted a proposal.
        private ?string $inboxMessageId,
    ) {}

    public function getOutcome(): AgentOperatingProfileDecisionOutcome
    {
        return $this->outcome;
    }

    public function getAppliedRevision(): ?int
    {
        return $this->appliedRevision;
    }

    public function getInboxMessageId(): ?string
    {
        return $this->inboxMessageId;
    }

    /**
     * @return array{outcome: string, appliedRevision: int|null, inboxMessageId: string|null}
     */
    public function jsonSerialize(): array
    {
        return [
            'outcome' => $this->outcome->value,
            'appliedRevision' => $this->appliedRevision,
            'inboxMessageId' => $this->inboxMessageId,
        ];
    }
}
