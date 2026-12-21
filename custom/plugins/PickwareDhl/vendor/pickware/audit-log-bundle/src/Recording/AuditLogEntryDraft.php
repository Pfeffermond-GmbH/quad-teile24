<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AuditLogBundle\Recording;

use Pickware\AuditLogBundle\Attribution\Actor;
use Pickware\AuditLogBundle\Attribution\Via;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class AuditLogEntryDraft
{
    /**
     * @param array<string, mixed>|null $actorSnapshot
     * @param array<string, mixed>|null $viaSnapshot
     */
    public function __construct(
        private readonly AuditLogScope $scope,
        private readonly Actor $actor,
        private readonly ?array $actorSnapshot,
        private readonly ?Via $via,
        private readonly ?array $viaSnapshot,
        private readonly string $startedAt,
    ) {}

    public function getScope(): AuditLogScope
    {
        return $this->scope;
    }

    public function getActor(): Actor
    {
        return $this->actor;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getActorSnapshot(): ?array
    {
        return $this->actorSnapshot;
    }

    public function getVia(): ?Via
    {
        return $this->via;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getViaSnapshot(): ?array
    {
        return $this->viaSnapshot;
    }

    public function getStartedAt(): string
    {
        return $this->startedAt;
    }
}
