<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DalBundle;

use RuntimeException;
use Throwable;

class SideEffectCompensationFailedException extends RuntimeException
{
    /**
     * @param non-empty-array<string, Throwable> $compensationFailuresByKey
     */
    public static function afterFinalFailure(array $compensationFailuresByKey, Throwable $failure): self
    {
        $compensationFailureMessages = [];
        foreach ($compensationFailuresByKey as $key => $compensationFailure) {
            $compensationFailureMessages[] = sprintf('\'%s\': %s', $key, $compensationFailure->getMessage());
        }

        return new self(
            sprintf(
                'Could not compensate the side effects of a failed transaction. %s',
                implode('; ', $compensationFailureMessages),
            ),
            previous: $failure,
        );
    }
}
