<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareExtensionsBundle\Context;

use Shopware\Core\Framework\Struct\Struct;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class OriginalUserIdContextExtension extends Struct
{
    public const EXTENSION_KEY = 'pickwareOriginalUserId';

    public function __construct(
        private readonly string $userId,
    ) {}

    public function getUserId(): string
    {
        return $this->userId;
    }
}
