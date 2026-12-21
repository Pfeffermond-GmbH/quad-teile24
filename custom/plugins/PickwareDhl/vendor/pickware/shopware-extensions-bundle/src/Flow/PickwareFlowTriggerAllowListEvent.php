<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareExtensionsBundle\Flow;

use Symfony\Contracts\EventDispatcher\Event;

class PickwareFlowTriggerAllowListEvent extends Event
{
    /**
     * @var list<string>
     */
    private array $allowedFlowTriggerNames = [];

    public function allowFlowTriggers(string ...$flowTriggerNames): void
    {
        array_push($this->allowedFlowTriggerNames, ...$flowTriggerNames);
    }

    /**
     * @return list<string>
     */
    public function getAllowedFlowTriggerNames(): array
    {
        return $this->allowedFlowTriggerNames;
    }
}
