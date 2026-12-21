<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Pagination;

use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Opaque pagination cursor as exchanged with the client. The wire form is a
 * URL-safe base64 string; the decoded form is owned by the codec that
 * produced it.
 */
#[Exclude]
final class Cursor
{
    public function __construct(public readonly string $encoded)
    {
        if ($encoded === '') {
            throw new InvalidArgumentException('Cursor must not be empty.');
        }
    }
}
