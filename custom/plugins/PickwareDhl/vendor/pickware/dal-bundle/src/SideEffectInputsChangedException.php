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

class SideEffectInputsChangedException extends RuntimeException
{
    public static function betweenAttempts(string $key): self
    {
        return new self(sprintf(
            'The inputs of the side effect \'%s\' changed between two attempts of the same transaction.',
            $key,
        ));
    }
}
