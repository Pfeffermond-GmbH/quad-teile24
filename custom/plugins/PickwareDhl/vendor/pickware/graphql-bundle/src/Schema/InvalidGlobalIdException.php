<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Schema;

use Pickware\GraphqlBundle\Error\AbstractClientFacingException;
use Pickware\GraphqlBundle\Error\ClientFacingException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Thrown by {@see GlobalId::decode()} when the supplied identifier is
 * not a valid Pickware global ID.
 *
 * Implements the {@see ClientFacingException}
 * contract so the caller (e.g. `node(id:)` resolver) gets a usable
 * `BAD_REQUEST` response with the offending value rather than the
 * default `Internal server error.` mask.
 */
#[Exclude]
final class InvalidGlobalIdException extends AbstractClientFacingException
{
    public const CODE = 'BAD_REQUEST';
}
