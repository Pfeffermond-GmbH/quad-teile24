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
 * Thrown when a single-entity lookup (e.g. a custom mutation that
 * targets a specific aggregate) cannot find the requested record.
 *
 * Note: the auto-generated `<entity>(id:)` and `node(id:)` resolvers
 * deliberately return `null` instead of throwing this — Relay clients
 * expect "no result" to be a normal nullable value, not an error. This
 * exception is intended for write paths and explicitly identified
 * lookups where the absence of a record is genuinely exceptional.
 */
#[Exclude]
final class EntityNotFoundException extends AbstractClientFacingException
{
    public const CODE = 'NOT_FOUND';
}
