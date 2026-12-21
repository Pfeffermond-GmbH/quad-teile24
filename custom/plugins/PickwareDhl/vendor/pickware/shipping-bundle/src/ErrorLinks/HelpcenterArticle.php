<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\ErrorLinks;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
final class HelpcenterArticle
{
    public function __construct(
        private readonly string $germanUrl,
        private readonly string $englishUrl,
    ) {}

    public function getGermanUrl(): string
    {
        return $this->germanUrl;
    }

    public function getEnglishUrl(): string
    {
        return $this->englishUrl;
    }
}
