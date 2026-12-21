<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\Version;

use GraphQL\Type\Schema;
use Pickware\FeatureFlagBundle\FeatureFlagService;
use Pickware\GraphqlApiBundle\PickwareGraphqlCloudTransportProdFeatureFlag;
use Pickware\GraphqlBundle\Deployment\GraphQlDeployment;
use Pickware\GraphqlBundle\Schema\SchemaProvider;

class GraphQlEndpointSchemaSelection
{
    public function __construct(
        private readonly FeatureFlagService $featureFlagService,
        private readonly SchemaProvider $schemaProvider,
    ) {}

    public function newestCutSchema(): Schema
    {
        $deployment = $this->featureFlagService->isActive(PickwareGraphqlCloudTransportProdFeatureFlag::NAME) ? GraphQlDeployment::Cloud : GraphQlDeployment::OnPremises;

        return $this->schemaProvider->schema(SupportedGraphQlApiVersion::newestCut()->toGraphQlApiVersion(), $deployment);
    }
}
