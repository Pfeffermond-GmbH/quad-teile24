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

use Closure;
use GraphQL\Executor\Values;
use GraphQL\Language\AST\DocumentNode;
use Mcp\Schema\Content\TextContent;
use Mcp\Schema\Result\CallToolResult;
use Pickware\GraphqlBundle\Cost\RequestCostMetrics;
use Pickware\GraphqlBundle\Error\GraphQLErrorFormatter;
use Pickware\GraphqlBundle\Execution\CallerRequirementsRule;
use Pickware\GraphqlBundle\Execution\GraphQLOperationExecutor;
use Pickware\GraphqlBundle\Schema\ValidationRulesProvider;
use Pickware\PhpStandardLibrary\Json\Json;
use Shopware\Core\Framework\Uuid\Uuid;
use Throwable;

/**
 * Runs one GraphQL operation for an MCP tool, through the executor the HTTP endpoint uses, and turns its outcome into the
 * tool's result: whether it ran, its data and errors, its cost and the record URNs of the records it returned.
 */
class GraphQlOperationRunner
{
    private const MAX_RESULT_BYTES = 64000;

    public function __construct(
        private readonly GraphQlToolContext $context,
        private readonly GraphQLOperationExecutor $executor,
        private readonly ValidationRulesProvider $validation,
        private readonly GraphQLErrorFormatter $formatter,
        private readonly GraphQlEntityReferences $references,
    ) {}

    /**
     * Runs a query. Errors of a query that ran, such as a field the caller may not read, come with its data, so they do
     * not fail the tool call.
     *
     * @param Closure(): array{DocumentNode, array<mixed>} $prepare returns the document and its variables, or throws to
     *     refuse the input before anything runs
     * @param Closure(DocumentNode, array<mixed>): void $checkBeforeExecution receives the document and the coerced
     *     variables of a valid operation, and throws to refuse it before it runs
     */
    public function runQuery(Closure $prepare, Closure $checkBeforeExecution): CallToolResult
    {
        return $this->run($prepare, $checkBeforeExecution, errorsFailTheCall: false);
    }

    /**
     * Runs a mutation. Any error fails the tool call; `executed` tells whether the mutation ran despite it.
     *
     * @param Closure(): array{DocumentNode, array<mixed>} $prepare returns the document and its variables, or throws to
     *     refuse the input before anything runs
     */
    public function runMutation(Closure $prepare): CallToolResult
    {
        return $this->run($prepare, null, errorsFailTheCall: true);
    }

    /**
     * @param Closure(): array{DocumentNode, array<mixed>} $prepare
     * @param (Closure(DocumentNode, array<mixed>): void)|null $checkBeforeExecution
     */
    private function run(Closure $prepare, ?Closure $checkBeforeExecution, bool $errorsFailTheCall): CallToolResult
    {
        $requestId = Uuid::randomHex();
        $executed = false;
        try {
            [$document, $variables] = $prepare();
            $schema = $this->context->schema();
            $executionContext = $this->context->executionContext();
            $metrics = $this->validation->forRequest($variables);
            $errors = $this->executor->validate($schema, $document, new RequestCostMetrics(
                [
                    ...$metrics->rules,
                    new CallerRequirementsRule($executionContext),
                ],
                $metrics->complexityRule,
                $metrics->maxComplexity,
                $metrics->maxDepth,
            ));
            if ($errors !== []) {
                return $this->result(false, ['errors' => $this->formatter->formatErrors($errors, $requestId, [])], [], $errorsFailTheCall);
            }
            $operation = $this->executor->resolveOperation($document, null);
            [$errors, $coercedVariables] = Values::getVariableValues($schema, $operation?->variableDefinitions, $variables);
            if ($errors !== null) {
                return $this->result(false, ['errors' => $this->formatter->formatErrors($errors, $requestId, [])], [], $errorsFailTheCall);
            }
            if ($checkBeforeExecution !== null) {
                $checkBeforeExecution($document, $coercedVariables ?? []);
            }
            $cost = $this->executor->requestedCost($schema, $document, $operation, $variables, $metrics);
            $executed = true;
            $payload = $this->executor->executeValidated($schema, $document, $executionContext, $variables, null, $requestId, []);
            $payload['extensions']['cost'] = ['requestedQueryCost' => $cost];
            try {
                $references = $this->references->collect($payload['data'] ?? null, $schema);
            } catch (Throwable $error) {
                // The links only add to the data, so the data the operation already returned is kept.
                $references = [];
                $payload['errors'] = [
                    ...$payload['errors'] ?? [],
                    ...$this->formatter->formatErrors([$error], $requestId, []),
                ];
            }

            return $this->result(true, $payload, $references, $errorsFailTheCall);
        } catch (Throwable $error) {
            return $this->result($executed, ['errors' => $this->formatter->formatErrors([$error], $requestId, [])], [], true);
        }
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, string> $references
     */
    private function result(bool $executed, array $payload, array $references, bool $errorsFailTheCall): CallToolResult
    {
        $result = [
            'executed' => $executed,
            // An operation whose fields were all skipped has an empty object as data, not an empty list.
            'data' => ($payload['data'] ?? null) === [] ? (object) [] : $payload['data'] ?? null,
            'errors' => $payload['errors'] ?? [],
            'extensions' => $payload['extensions'] ?? (object) [],
            'entityReferences' => (object) $references,
        ];
        if (mb_strlen(Json::stringify($result), '8bit') > self::MAX_RESULT_BYTES) {
            $result['data'] = null;
            $result['entityReferences'] = (object) [];
            $result['errors'] = [
                [
                    'message' => $executed ? 'The operation ran, but its response exceeds the result limit, so no result is returned. Do not run it again to see the result: a mutation would change the shop again. Read the changed records instead.' : 'GraphQL response exceeds the result limit. Request fewer fields or a smaller page; no partial result is returned.',
                    'extensions' => ['code' => 'BAD_REQUEST'],
                ],
            ];
        }

        return new CallToolResult(
            content: [new TextContent(text: Json::stringify($result))],
            // `executed` still tells whether the operation ran, in which case a mutation may have changed the shop
            // despite the errors.
            isError: ($errorsFailTheCall || !$executed) && $result['errors'] !== [],
            structuredContent: $result,
        );
    }
}
