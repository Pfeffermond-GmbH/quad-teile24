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
 * @method void add(InboxMessageContextElementEntity $entity)
 * @method void set(string $key, InboxMessageContextElementEntity $entity)
 * @method InboxMessageContextElementEntity[] getIterator()
 * @method InboxMessageContextElementEntity[] getElements()
 * @method InboxMessageContextElementEntity|null get(string $key)
 * @method InboxMessageContextElementEntity|null first()
 * @method InboxMessageContextElementEntity|null last()
 *
 * @extends EntityCollection<InboxMessageContextElementEntity>
 */
class InboxMessageContextElementCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return InboxMessageContextElementEntity::class;
    }
}
