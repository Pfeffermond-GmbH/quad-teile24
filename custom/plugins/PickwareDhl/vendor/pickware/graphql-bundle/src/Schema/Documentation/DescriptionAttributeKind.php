<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Schema\Documentation;

/**
 * Distinguishes the three states {@see DescriptionResolver::read()} can
 * find when scanning a reflection surface for `#[GraphQLDescription]`:
 * the attribute is present (exactly once), it is missing entirely, or
 * it is present more than once (always a build error).
 */
enum DescriptionAttributeKind
{
    case Attribute;
    case Absent;
    case Duplicate;
}
