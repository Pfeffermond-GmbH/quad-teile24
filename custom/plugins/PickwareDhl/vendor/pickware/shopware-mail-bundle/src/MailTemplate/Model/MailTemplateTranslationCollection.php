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
 * @extends EntityCollection<MailTemplateTranslation>
 * @method void                          add(MailTemplateTranslation $entity)
 * @method void                          set(string $key, MailTemplateTranslation $entity)
 * @method MailTemplateTranslation[]     getIterator()
 * @method MailTemplateTranslation[]     getElements()
 * @method MailTemplateTranslation|null  get(string $key)
 * @method MailTemplateTranslation|null  first()
 * @method MailTemplateTranslation|null  last()
 */
class MailTemplateTranslationCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return MailTemplateTranslation::class;
    }
}
