<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle;

use Pickware\FeatureFlagBundle\ProductionFeatureFlag;

/**
 * Read-only mode for the Pickware GraphQL HTTP endpoint. When inactive,
 * the endpoint accepts `query` operations only — requests carrying a
 * `mutation` operation are rejected with a structured GraphQL error
 * envelope (HTTP 200, `errors[].extensions.code = "FORBIDDEN"`).
 *
 * Defaults to active so that customers who have the GraphQL API
 * unlocked get the full surface; tiers that only buy read access flip
 * this flag off via the license bundle.
 */
class PickwareGraphqlMutationsProdFeatureFlag extends ProductionFeatureFlag
{
    public const NAME = 'pickware-graphql.prod.mutations';

    public function __construct()
    {
        parent::__construct(name: self::NAME, isActiveOnPremises: false, tags: ['graphql']);
    }
}
