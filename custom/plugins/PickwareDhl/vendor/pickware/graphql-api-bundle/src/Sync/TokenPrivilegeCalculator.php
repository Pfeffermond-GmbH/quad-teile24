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

/**
 * Pure mapping between persisted token-to-scope assignments and the
 * sorted, deduplicated set of Shopware ACL privileges that the token's
 * dedicated role must carry.
 *
 * A `read` assignment grants the scope's read ACL privileges; a `write`
 * assignment grants both the read and write privilege lists of the same
 * scope (write satisfies read).
 *
 * The output list is sorted ASCII-asc to keep the persisted role
 * payload byte-stable across role-sync runs — callers that only want to
 * know whether the role needs to be rewritten can compare the two
 * arrays directly.
 */
final class TokenPrivilegeCalculator
{
    /**
     * @param iterable<TokenScopeAssignment> $assignments
     * @return list<string>
     */
    public function calculate(iterable $assignments): array
    {
        $privileges = [];
        foreach ($assignments as $assignment) {
            foreach ($assignment->readPrivileges as $privilege) {
                $privileges[$privilege] = true;
            }
            if ($assignment->accessLevel === AccessLevel::Write) {
                foreach ($assignment->writePrivileges as $privilege) {
                    $privileges[$privilege] = true;
                }
            }
        }

        $result = array_keys($privileges);
        sort($result);

        return $result;
    }
}
