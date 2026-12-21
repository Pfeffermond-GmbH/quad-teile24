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
 * @method void add(InboxMessageActionEntity $entity)
 * @method void set(string $key, InboxMessageActionEntity $entity)
 * @method InboxMessageActionEntity[] getIterator()
 * @method InboxMessageActionEntity[] getElements()
 * @method InboxMessageActionEntity|null get(string $key)
 * @method InboxMessageActionEntity|null first()
 * @method InboxMessageActionEntity|null last()
 *
 * @extends EntityCollection<InboxMessageActionEntity>
 */
class InboxMessageActionCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return InboxMessageActionEntity::class;
    }
}
