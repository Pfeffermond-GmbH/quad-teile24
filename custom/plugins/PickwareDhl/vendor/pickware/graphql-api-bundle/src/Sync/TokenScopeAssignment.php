<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\Sync;

use Pickware\GraphqlBundle\AccessScope\AccessLevel;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Pure-data DTO that {@see TokenPrivilegeCalculator} consumes. Decouples
 * the privilege-mapping algorithm from the DAL entity shape so the
 * calculator can be unit-tested without faking eager-loaded
 * `accessScope` associations.
 *
 * @internal
 */
#[Exclude]
final readonly class TokenScopeAssignment
{
    /**
     * @param list<string> $readPrivileges
     * @param list<string> $writePrivileges
     */
    public function __construct(
        public AccessLevel $accessLevel,
        public array $readPrivileges,
        public array $writePrivileges,
    ) {}
}
