<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Execution;

use Pickware\GraphqlBundle\AccessScope\GraphQLAccessScopeSet;
use Pickware\GraphqlBundle\Version\GraphQlApiVersion;
use Shopware\Core\Framework\Context;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
readonly class GraphQLCallerContext
{
    /**
     * What this kind of caller can give a field beyond its Shopware context and access scopes: nothing, unless it is a
     * request to the authenticated HTTP endpoint.
     *
     * @var list<GraphQLCallerRequirement>
     */
    public const PROVIDED_REQUIREMENTS = [];

    public function __construct(
        public Context $shopwareContext,
        public GraphQLAccessScopeSet $accessScopes,
        public GraphQlApiVersion $apiVersion,
    ) {}

    /**
     * @return list<GraphQLCallerRequirement>
     */
    public function providedRequirements(): array
    {
        return static::PROVIDED_REQUIREMENTS;
    }
}
