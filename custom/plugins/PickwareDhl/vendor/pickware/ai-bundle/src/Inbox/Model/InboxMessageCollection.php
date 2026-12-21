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
 * @method void add(InboxMessageEntity $entity)
 * @method void set(string $key, InboxMessageEntity $entity)
 * @method InboxMessageEntity[] getIterator()
 * @method InboxMessageEntity[] getElements()
 * @method InboxMessageEntity|null get(string $key)
 * @method InboxMessageEntity|null first()
 * @method InboxMessageEntity|null last()
 *
 * @extends EntityCollection<InboxMessageEntity>
 */
class InboxMessageCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return InboxMessageEntity::class;
    }
}
