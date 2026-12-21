<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle;

use Pickware\FeatureFlagBundle\ProductionFeatureFlag;
use Pickware\GraphqlBundle\Schema\ValidationRulesProvider;

/**
 * When active, schema introspection stays enabled even in the `prod`
 * Symfony environment — useful when support needs to debug a live
 * tenant's schema without redeploying. Inactive by default, so the
 * existing `prod`-only introspection ban from
 * {@see ValidationRulesProvider} still
 * applies.
 */
class PickwareGraphqlIntrospectionProdFeatureFlag extends ProductionFeatureFlag
{
    public const NAME = 'pickware-graphql.prod.introspection';

    public function __construct()
    {
        parent::__construct(name: self::NAME, isActiveOnPremises: false, tags: ['graphql']);
    }
}
