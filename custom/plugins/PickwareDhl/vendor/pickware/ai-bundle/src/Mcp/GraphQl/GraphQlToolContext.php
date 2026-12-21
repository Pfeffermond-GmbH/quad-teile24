<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\GraphQl;

use GraphQL\Type\Schema;
use Pickware\AiBundle\Mcp\ShopwareContextResolver;
use Pickware\GraphqlApiBundle\Version\GraphQlEndpointSchemaSelection;
use Pickware\GraphqlApiBundle\Version\SupportedGraphQlApiVersion;
use Pickware\GraphqlBundle\AccessScope\AccessLevel;
use Pickware\GraphqlBundle\AccessScope\GraphQLAccessScopeRegistry;
use Pickware\GraphqlBundle\AccessScope\GraphQLAccessScopeSet;
use Pickware\GraphqlBundle\Execution\GraphQLCallerContext;
use Shopware\Core\Framework\Context;

class GraphQlToolContext
{
    public function __construct(
        private readonly GraphQlEndpointSchemaSelection $schemaSelection,
        private readonly ShopwareContextResolver $contextResolver,
        private readonly GraphQLAccessScopeRegistry $scopeRegistry,
    ) {}

    public function schema(): Schema
    {
        return $this->schemaSelection->newestCutSchema();
    }

    public function executionContext(): GraphQLCallerContext
    {
        $context = $this->contextResolver->getAdminApiContext();
        $levels = [];
        foreach ($this->scopeRegistry->all() as $scope) {
            if (!$this->isAllowedAll($scope->readAclPrivileges(), $context)) {
                continue;
            }
            $levels[$scope->technicalName()] = $this->isAllowedAll($scope->writeAclPrivileges(), $context) ? AccessLevel::Write : AccessLevel::Read;
        }

        return new GraphQLCallerContext($context, new GraphQLAccessScopeSet($levels), SupportedGraphQlApiVersion::newestCut()->toGraphQlApiVersion());
    }

    /**
     * @param list<string> $privileges
     */
    private function isAllowedAll(array $privileges, Context $context): bool
    {
        foreach ($privileges as $privilege) {
            if (!$context->isAllowed($privilege)) {
                return false;
            }
        }

        return true;
    }
}
