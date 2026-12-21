<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\Tool;

use GraphQL\Language\AST\ArgumentNode;
use GraphQL\Language\AST\DocumentNode;
use GraphQL\Language\AST\FieldNode;
use GraphQL\Language\AST\Node;
use GraphQL\Language\Lexer;
use GraphQL\Language\Parser;
use GraphQL\Language\Source;
use GraphQL\Language\Token;
use GraphQL\Language\Visitor;
use GraphQL\Utils\AST;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Schema\Result\CallToolResult;
use Mcp\Schema\ToolAnnotations;
use Pickware\AiBundle\Mcp\GraphQl\GraphQlOperationRunner;
use Pickware\AiBundle\Mcp\GraphQl\GraphQlToolsDevFeatureFlag;
use Pickware\GraphqlBundle\Error\GraphQLValidationException;
use Pickware\GraphqlBundle\Execution\GraphQLOperationExecutor;
use Pickware\PhpStandardLibrary\Json\Json;

#[McpTool(
    name: 'execute_graphql_query',
    description: 'Runs one read-only Pickware GraphQL query with variables. Validates fields and inputs before execution. Use discovered schema names and select id alongside entity fields. entityReferences maps GraphQL IDs to clickable record URNs. Include every reported record’s URN in chat or inbox bodies, even when only its number is requested. For relationship rows, add a column for the row’s own URN alongside the related records’ URNs: related links do not identify the row itself. Keep requested numbers and codes beside URNs: the UI may label links with other fields. Copy URNs without entity-tool lookups; retain GraphQL IDs for subsequent queries. Request first: 1–50 on connections. Paginate with pageInfo { hasNextPage endCursor } and after. Returns data, errors (including partial-data errors), and cost metadata. When the client stores results, the stored input starts at .data, not .result.data. Mutations and subscriptions are rejected.',
    annotations: new ToolAnnotations(readOnlyHint: true, destructiveHint: false, idempotentHint: true, openWorldHint: false),
)]
#[McpToolFeatureFlags(allOf: [GraphQlToolsDevFeatureFlag::NAME])]
class ExecuteGraphQlQueryTool
{
    public function __construct(
        private readonly GraphQlOperationRunner $runner,
        private readonly GraphQLOperationExecutor $executor,
    ) {}

    /** @param array<string, mixed> $variables */
    #[Schema(properties: [
        'variables' => [
            // The SDK decodes an empty JSON object to [] before validating arguments.
            'type' => [
                'object',
                'array',
            ],
            'maxItems' => 0,
            'description' => 'GraphQL variables as an object keyed by variable name; use {} when none are needed.',
            'additionalProperties' => true,
        ],
    ])]
    public function __invoke(
        #[Schema(minLength: 1, maxLength: 20000)] string $query,
        array $variables,
    ): CallToolResult {
        return $this->runner->runQuery(
            function() use ($query, $variables): array {
                if ($variables !== [] && array_is_list($variables)) {
                    throw new GraphQLValidationException('Variables must be an object keyed by variable name.');
                }
                if (mb_strlen($query, '8bit') > 20000 || mb_strlen(Json::stringify($variables), '8bit') > 64000) {
                    throw new GraphQLValidationException('Query or variables exceed the input limit.');
                }
                $lexer = new Lexer(new Source($query));
                for ($tokens = 0; $lexer->advance()->kind !== Token::EOF; $tokens++) {
                    if ($tokens >= 3000) {
                        throw new GraphQLValidationException('Query exceeds the token limit.');
                    }
                }
                $document = Parser::parse($query, ['recursionLimit' => 100]);
                $operation = $this->executor->resolveOperation($document, null);
                if ($operation === null || $operation->operation !== 'query') {
                    throw new GraphQLValidationException('Only one query operation is allowed. Mutations and subscriptions are unavailable.');
                }

                return [
                    $document,
                    $variables,
                ];
            },
            fn(DocumentNode $document, array $coercedVariables) => Visitor::visit($document, [
                'Argument' => function(Node $node) use ($coercedVariables): void {
                    assert($node instanceof ArgumentNode);
                    if (in_array($node->name->value, ['first', 'last'], true)) {
                        $value = AST::valueFromASTUntyped($node->value, $coercedVariables);
                        // Null leaves the page size to the connection's default.
                        if ($value !== null && (!is_int($value) || $value < 1 || $value > 50)) {
                            throw new GraphQLValidationException('Connection page sizes must be between 1 and 50.');
                        }
                    }
                },
                'Field' => function(Node $node): void {
                    assert($node instanceof FieldNode);
                    if (str_starts_with($node->name->value, '__') && $node->name->value !== '__typename') {
                        throw new GraphQLValidationException('Use the schema discovery tools instead of raw introspection.');
                    }
                },
            ]),
        );
    }
}
