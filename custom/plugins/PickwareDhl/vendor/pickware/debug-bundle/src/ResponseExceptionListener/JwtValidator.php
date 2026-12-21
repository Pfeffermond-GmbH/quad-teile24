<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DebugBundle\ResponseExceptionListener;

/**
 * @deprecated Only kept so that older releases of pickware/api-error-handling-bundle still find the service. Use
 * {@see DebugHeaderValidator} instead. Will be removed with the next major release of pickware/debug-bundle.
 */
class JwtValidator
{
    public function isJwtTokenValid(string $token): bool
    {
        return false;
    }
}
