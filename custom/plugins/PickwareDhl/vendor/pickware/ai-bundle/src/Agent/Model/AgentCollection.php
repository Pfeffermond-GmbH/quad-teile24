<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Agent\Model;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @method void add(AgentEntity $entity)
 * @method void set(string $key, AgentEntity $entity)
 * @method AgentEntity[] getIterator()
 * @method AgentEntity[] getElements()
 * @method AgentEntity|null get(string $key)
 * @method AgentEntity|null first()
 * @method AgentEntity|null last()
 *
 * @extends EntityCollection<AgentEntity>
 */
class AgentCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return AgentEntity::class;
    }
}
