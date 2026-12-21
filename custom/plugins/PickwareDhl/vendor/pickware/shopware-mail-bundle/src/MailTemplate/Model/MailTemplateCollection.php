<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareMailBundle\MailTemplate\Model;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @extends EntityCollection<MailTemplate>
 * @method void                add(MailTemplate $entity)
 * @method void                set(string $key, MailTemplate $entity)
 * @method MailTemplate[]      getIterator()
 * @method MailTemplate[]      getElements()
 * @method MailTemplate|null   get(string $key)
 * @method MailTemplate|null   first()
 * @method MailTemplate|null   last()
 */
class MailTemplateCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return MailTemplate::class;
    }
}
