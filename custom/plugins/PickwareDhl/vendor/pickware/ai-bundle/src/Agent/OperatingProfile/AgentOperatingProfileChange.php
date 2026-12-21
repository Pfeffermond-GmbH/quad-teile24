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

use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
readonly class AgentOperatingProfileChange
{
    public function __construct(
        private AgentOperatingProfileChangeType $type,
        // The review run that proposed the change, or the chat session that drafted it.
        private string $referenceId,
    ) {}

    /**
     * @param array<array-key, mixed> $change
     */
    public static function fromArray(array $change): self
    {
        $type = is_string($change['type'] ?? null) ? AgentOperatingProfileChangeType::tryFrom($change['type']) : null;
        if ($type === null) {
            throw new InvalidArgumentException('A change is either a "proposal" or a "chatDraft".');
        }

        $referenceKey = self::getReferenceKey($type);
        $referenceId = $change[$referenceKey] ?? null;
        if (!is_string($referenceId) || $referenceId === '') {
            throw new InvalidArgumentException(sprintf('A change of type "%s" needs its "%s".', $type->value, $referenceKey));
        }

        return new self($type, $referenceId);
    }

    public function getType(): AgentOperatingProfileChangeType
    {
        return $this->type;
    }

    public function getReferenceId(): string
    {
        return $this->referenceId;
    }

    /**
     * The change as the runtime names it.
     *
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            self::getReferenceKey($this->type) => $this->referenceId,
        ];
    }

    private static function getReferenceKey(AgentOperatingProfileChangeType $type): string
    {
        return match ($type) {
            AgentOperatingProfileChangeType::Proposal => 'pickwareAgentRunId',
            AgentOperatingProfileChangeType::ChatDraft => 'chatSessionId',
        };
    }
}
