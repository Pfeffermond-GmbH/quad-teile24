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

use GraphQL\Error\Error;
use GraphQL\GraphQL;
use GraphQL\Language\AST\DocumentNode;
use GraphQL\Language\AST\NodeList;
use GraphQL\Language\AST\OperationDefinitionNode;
use GraphQL\Type\Schema;
use GraphQL\Validator\DocumentValidator;
use GraphQL\Validator\Rules\QueryComplexity;
use Pickware\ApiErrorHandlingBundle\ErrorStashingService;
use Pickware\GraphqlBundle\Cost\RequestCostMetrics;
use Pickware\GraphqlBundle\Error\GraphQLErrorFormatter;
use Pickware\GraphqlBundle\Error\GraphQLValidationException;

final class GraphQLOperationExecutor
{
    public function __construct(
        private readonly ErrorStashingService $errorStashingService,
        private readonly GraphQLErrorFormatter $errorFormatter,
    ) {}

    /** @return list<Error> */
    public function validate(Schema $schema, DocumentNode $document, RequestCostMetrics $metrics): array
    {
        try {
            return DocumentValidator::validate($schema, $document, $metrics->rules);
        } catch (Error $error) {
            return [$error];
        }
    }

    public function resolveOperation(DocumentNode $document, ?string $operationName): ?OperationDefinitionNode
    {
        $operations = [];
        foreach ($document->definitions as $definition) {
            if ($definition instanceof OperationDefinitionNode) {
                $operations[] = $definition;
            }
        }
        if ($operationName !== null && $operationName !== '') {
            foreach ($operations as $operation) {
                if ($operation->name?->value === $operationName) {
                    return $operation;
                }
            }

            throw new GraphQLValidationException(sprintf('Unknown operation named "%s".', $operationName));
        }
        if (count($operations) > 1) {
            throw new GraphQLValidationException('Must provide operation name if query contains multiple operations.');
        }

        return $operations[0] ?? null;
    }

    /** @param array<string, mixed>|null $variables */
    public function requestedCost(
        Schema $schema,
        DocumentNode $document,
        ?OperationDefinitionNode $operation,
        ?array $variables,
        RequestCostMetrics $metrics,
    ): int {
        $operations = 0;
        $fragments = [];
        foreach ($document->definitions as $definition) {
            if ($definition instanceof OperationDefinitionNode) {
                $operations++;
            } else {
                $fragments[] = $definition;
            }
        }
        if ($operations <= 1 || $operation === null) {
            return $metrics->complexityRule->getQueryComplexity();
        }

        // QueryComplexity retains the last operation's score, not necessarily the selected operation's.
        $document = new DocumentNode(['definitions' => new NodeList([$operation, ...$fragments])]);
        $complexity = new QueryComplexity($metrics->maxComplexity);
        $complexity->setRawVariableValues($variables ?? []);
        DocumentValidator::validate($schema, $document, [$complexity]);

        return $complexity->getQueryComplexity();
    }

    /**
     * @param array<string, mixed>|null $variables
     * @param list<string> $locales
     * @return array<string, mixed>
     */
    public function executeValidated(
        Schema $schema,
        DocumentNode $document,
        GraphQLCallerContext $context,
        ?array $variables,
        ?string $operationName,
        string $requestId,
        array $locales,
    ): array {
        $result = GraphQL::executeQuery($schema, $document, null, $context, $variables, $operationName, null, []);
        foreach ($this->errorStashingService->getStashedErrorsAndClearStash() as $functionIdentifier => $stashedErrors) {
            foreach ($stashedErrors as $stashed) {
                $result->errors[] = new Error(
                    message: $stashed->getMessage(),
                    extensions: ['stashedAt' => $functionIdentifier],
                    previous: $stashed,
                );
            }
        }
        $errors = $result->errors;
        $result->errors = [];
        $payload = $result->toArray();
        if ($errors === []) {
            return $payload;
        }

        // First, as the GraphQL specification recommends and the endpoint has always answered.
        return [
            'errors' => $this->errorFormatter->formatErrors($errors, $requestId, $locales),
            ...$payload,
        ];
    }
}
