<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Error;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Thrown by mutations when the requested write conflicts with the
 * current state of the aggregate (e.g. optimistic-locking version
 * mismatch, attempting to transition an order out of a terminal state,
 * uniqueness violation surfaced from the DAL).
 *
 * Surfaces to the client as `extensions.code = "CONFLICT"`.
 */
#[Exclude]
final class ConflictException extends AbstractClientFacingException
{
    public const CODE = 'CONFLICT';
}
