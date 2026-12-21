<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\OAuthBundle\Client;

use RuntimeException;

class ClientMetadataValidationException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCode = 'invalid_client_metadata',
    ) {
        parent::__construct($message);
    }
}
