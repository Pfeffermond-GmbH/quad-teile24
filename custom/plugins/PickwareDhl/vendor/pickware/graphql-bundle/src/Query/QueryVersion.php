<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Query;

use Attribute;
use Pickware\GraphqlBundle\Mutation\MutationVersion;
use Pickware\GraphqlBundle\Version\GraphQlApiVersion;
use Pickware\GraphqlBundle\Version\GraphQlApiVersionWindow;
use TheCodingMachine\GraphQLite\Annotations\Query;

/**
 * Declares the `[sinceVersion, removedInVersion)` API-version window in which a {@see Query} method is a field of the
 * `Query` root type, with the semantics of {@see GraphQlApiVersionWindow} and the same role as {@see MutationVersion}
 * for mutations. Without the attribute the query is part of every API version.
 */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class QueryVersion
{
    public function __construct(
        public ?GraphQlApiVersion $sinceVersion = null,
        public ?GraphQlApiVersion $removedInVersion = null,
    ) {}
}
