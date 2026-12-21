<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Inbox\Model;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @method void add(InboxMessageStepEntity $entity)
 * @method void set(string $key, InboxMessageStepEntity $entity)
 * @method InboxMessageStepEntity[] getIterator()
 * @method InboxMessageStepEntity[] getElements()
 * @method InboxMessageStepEntity|null get(string $key)
 * @method InboxMessageStepEntity|null first()
 * @method InboxMessageStepEntity|null last()
 *
 * @extends EntityCollection<InboxMessageStepEntity>
 */
class InboxMessageStepCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return InboxMessageStepEntity::class;
    }
}
