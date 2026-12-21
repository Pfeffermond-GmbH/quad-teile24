<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\AccessScope;

/**
 * The two access levels a token may hold for a given
 * {@see GraphQLAccessScope}. `Write` always satisfies `Read`; the reverse is
 * not true. Authorization checks consult these via
 * {@see GraphQLAccessScopeSet::hasRead()} and
 * {@see GraphQLAccessScopeSet::hasWrite()}.
 */
enum AccessLevel: string
{
    case Read = 'read';
    case Write = 'write';

    /**
     * Returns true when this level satisfies the requested level. `Write`
     * satisfies both `Read` and `Write`. `Read` satisfies only `Read`.
     */
    public function satisfies(AccessLevel $required): bool
    {
        return match ($required) {
            self::Read => true,
            self::Write => $this === self::Write,
        };
    }
}
