<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent\Runtime;

use DateTimeImmutable;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Something that happened in the shop and that the agent runtime is told about.
 *
 * Separate from the queued message that carries it, so the runtime client describes the runtime
 * rather than the transport a caller happened to reach it through.
 */
#[Exclude]
readonly class AgentRuntimeEvent
{
    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        public string $eventType,
        public string $eventId,
        public DateTimeImmutable $occurredAt,
        public array $payload,
    ) {}
}
