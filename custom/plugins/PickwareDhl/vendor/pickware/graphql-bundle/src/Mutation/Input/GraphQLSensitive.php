<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Mutation\Input;

use Attribute;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Marks a mutation or query argument, or an input-object DTO field, whose value must never be stored in plain text,
 * such as a password. The request diagnostic log replaces the value with a placeholder.
 */
#[Exclude]
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final class GraphQLSensitive
{
    public function __construct() {}
}
