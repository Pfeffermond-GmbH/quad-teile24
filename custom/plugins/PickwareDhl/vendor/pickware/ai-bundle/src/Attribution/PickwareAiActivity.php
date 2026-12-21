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

use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;

#[Exclude]
class PickwareAiActivity
{
    // Wire contract with pickware-ai (ai-activity-header.ts): unauthenticated, so it attributes and never authorizes.
    public const HEADER = 'X-Pickware-Ai-Activity';
    private const UUID_PATTERN = '/^[0-9a-f]{8}-?[0-9a-f]{4}-?[0-9a-f]{4}-?[0-9a-f]{4}-?[0-9a-f]{12}$/i';

    private function __construct(
        private readonly ?string $chatSessionId,
        private readonly ?string $chatAgentId,
        private readonly ?string $agentRunId,
    ) {}

    public static function fromRequest(Request $request): ?self
    {
        $header = $request->headers->get(self::HEADER);
        if ($header === null) {
            return null;
        }

        // An RFC 9651 dictionary whose one member names the activity and is followed by its parameters.
        $member = HeaderUtils::split($header, ',;=')[0] ?? [];
        $activityId = self::findUuid($member[0][1] ?? null);
        $parameters = HeaderUtils::combine(array_slice($member, 1));
        if ($activityId === null) {
            return null;
        }

        return match ($member[0][0]) {
            'chat' => new self(
                chatSessionId: $activityId,
                chatAgentId: self::findAgentId($parameters['agent'] ?? null),
                agentRunId: null,
            ),
            'run' => new self(chatSessionId: null, chatAgentId: null, agentRunId: $activityId),
            default => null,
        };
    }

    public function getChatSessionId(): ?string
    {
        return $this->chatSessionId;
    }

    public function getChatAgentId(): ?string
    {
        return $this->chatAgentId;
    }

    public function getAgentRunId(): ?string
    {
        return $this->agentRunId;
    }

    private static function findUuid(mixed $value): ?string
    {
        return is_string($value) && preg_match(self::UUID_PATTERN, $value) === 1 ? $value : null;
    }

    private static function findAgentId(mixed $value): ?string
    {
        return is_string($value) && Uuid::isValid($value) ? $value : null;
    }
}
