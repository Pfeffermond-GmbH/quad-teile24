<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\Controller;

use GraphQL\Language\AST\DocumentNode;
use GraphQL\Type\Schema;
use Pickware\GraphqlApiBundle\Diagnostics\GraphQLRequestDiagnostic;
use Pickware\GraphqlBundle\Execution\GraphQLExecutionContext;
use Pickware\GraphqlBundle\Version\GraphQlApiVersion;
use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Symfony\Component\HttpFoundation\Request;

#[Exclude]
final readonly class PreparedGraphQLOperation
{
    /**
     * @param array<string, mixed>|null $variables
     */
    public function __construct(
        public Request $request,
        public GraphQLRequestDiagnostic $diagnostic,
        public GraphQlApiVersion $apiVersion,
        public Schema $schema,
        public DocumentNode $document,
        public GraphQLExecutionContext $executionContext,
        public ?array $variables,
        public ?string $operationName,
        public int $requestedCost,
    ) {}
}
