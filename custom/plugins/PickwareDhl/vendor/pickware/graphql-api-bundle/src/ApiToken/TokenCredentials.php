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

use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * One-shot credentials: the plaintext secret is only ever exposed here, so
 * the Administration UI must surface it to the user immediately.
 */
#[Exclude]
final class TokenCredentials
{
    public function __construct(
        public readonly string $tokenId,
        public readonly string $accessKey,
        public readonly string $secretAccessKey,
    ) {}
}
