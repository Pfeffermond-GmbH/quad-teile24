<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AuditLogBundle\Attribution;

use Shopware\Core\Framework\Struct\Struct;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class Attribution extends Struct
{
    public function __construct(
        private readonly Actor $actor,
        private readonly ?Via $via,
    ) {}

    public function getActor(): Actor
    {
        return $this->actor;
    }

    public function getVia(): ?Via
    {
        return $this->via;
    }

    public function withActor(Actor $actor): self
    {
        return new self($actor, $this->via);
    }

    public function withVia(Via $via): self
    {
        return new self($this->actor, $via);
    }
}
