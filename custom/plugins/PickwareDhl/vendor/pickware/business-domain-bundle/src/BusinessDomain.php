<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\BusinessDomainBundle;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
class BusinessDomain
{
    /**
     * @param list<string> $fields DAL property names that belong to $domain instead of the entity's default domain
     */
    public function __construct(
        private readonly Domain $domain,
        private readonly array $fields = [],
    ) {}

    public function getDomain(): Domain
    {
        return $this->domain;
    }

    /**
     * @return list<string>
     */
    public function getFields(): array
    {
        return $this->fields;
    }
}
