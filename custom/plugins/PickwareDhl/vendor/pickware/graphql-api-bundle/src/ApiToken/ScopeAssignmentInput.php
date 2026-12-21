<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\ApiToken;

use Pickware\GraphqlBundle\AccessScope\AccessLevel;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
final class ScopeAssignmentInput
{
    public function __construct(
        public readonly string $accessScopeId,
        public readonly AccessLevel $accessLevel,
    ) {}
}
