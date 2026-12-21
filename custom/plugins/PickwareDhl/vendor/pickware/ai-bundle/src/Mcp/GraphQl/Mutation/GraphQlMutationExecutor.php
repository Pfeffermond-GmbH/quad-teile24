<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\GraphQl\Mutation;

use GraphQL\Language\Parser;
use GraphQL\Language\Printer;
use GraphQL\Type\Definition\Argument;
use GraphQL\Type\Definition\FieldDefinition;
use GraphQL\Type\Definition\HasFieldsType;
use GraphQL\Type\Definition\IDType;
use GraphQL\Type\Definition\InputObjectField;
use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\ListOfType;
use GraphQL\Type\Definition\NonNull;
use GraphQL\Type\Definition\Type;
use GraphQL\Type\Definition\UnionType;
use GraphQL\Utils\AST;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\Result\CallToolResult;
use Pickware\AiBundle\Mcp\GraphQl\GraphQlOperationRunner;
use Pickware\GraphqlBundle\Error\GraphQLValidationException;
use Pickware\GraphqlBundle\Schema\GlobalId;
use Pickware\PhpStandardLibrary\Json\Json;

/**
 * Runs one GraphQL mutation: builds the mutation document from the mutation's name and runs it under the access scopes the
 * caller's own ACL grants.
 */
class GraphQlMutationExecutor
{
    private const MAX_VARIABLES_BYTES = 64000;
    private const RECORD_ID_PATTERN = '/^(?:urn:pw:[a-z0-9_]+:)?(?<id>[0-9a-f]{32})$/i';

    public function __construct(
        private readonly GraphQlMutationCatalog $catalog,
        private readonly GraphQlOperationRunner $runner,
    ) {}

    /**
     * @param string $toolName the name of the mutation's tool
     * @param array<mixed> $variables the mutation's arguments keyed by argument name
     */
    public function execute(string $toolName, array $variables): CallToolResult
    {
        return $this->runner->runMutation(
            function() use ($toolName, $variables): array {
                if ($variables !== [] && array_is_list($variables)) {
                    throw new GraphQLValidationException('Variables must be an object keyed by argument name.');
                }
                if (mb_strlen(Json::stringify($variables), '8bit') > self::MAX_VARIABLES_BYTES) {
                    throw new GraphQLValidationException('The variables exceed the input limit.');
                }
                try {
                    $field = $this->catalog->getMutationByToolName($toolName);
                } catch (ToolCallException $exception) {
                    throw new GraphQLValidationException($exception->getMessage(), previous: $exception);
                }
                $unknownArguments = array_diff(array_keys($variables), array_map(fn($argument): string => $argument->name, $field->args));
                if ($unknownArguments !== []) {
                    throw new GraphQLValidationException(sprintf(
                        'Unknown arguments %s for mutation "%s".',
                        implode(', ', $unknownArguments),
                        $field->name,
                    ));
                }

                return [
                    Parser::parse($this->buildDocument($field)),
                    $this->withGlobalIds($field->args, $variables),
                ];
            },
        );
    }

    /**
     * The read tools name records by their UUID or record URN, while the mutations take global IDs. A mutation decodes
     * only the ID part of a global ID, so the type name it is encoded with does not matter.
     *
     * @param array<Argument|InputObjectField> $fields
     * @param array<mixed> $values
     * @return array<mixed>
     */
    private function withGlobalIds(array $fields, array $values): array
    {
        foreach ($fields as $field) {
            if (array_key_exists($field->name, $values)) {
                $values[$field->name] = $this->withGlobalId($field->getType(), $values[$field->name]);
            }
        }

        return $values;
    }

    private function withGlobalId(Type $type, mixed $value): mixed
    {
        if ($type instanceof NonNull) {
            return $this->withGlobalId($type->getWrappedType(), $value);
        }
        if ($type instanceof ListOfType) {
            if (!is_array($value) || !array_is_list($value)) {
                return $value;
            }

            return array_map(fn(mixed $item): mixed => $this->withGlobalId($type->getWrappedType(), $item), $value);
        }
        if ($type instanceof InputObjectType) {
            return is_array($value) && !array_is_list($value) ? $this->withGlobalIds($type->getFields(), $value) : $value;
        }
        if ($type instanceof IDType && is_string($value) && preg_match(self::RECORD_ID_PATTERN, $value, $matches) === 1) {
            return GlobalId::encode('Node', mb_strtolower($matches['id']));
        }

        return $value;
    }

    private function buildDocument(FieldDefinition $field): string
    {
        $variableDefinitions = [];
        $arguments = [];
        foreach ($field->args as $argument) {
            $variableDefinitions[] = sprintf(
                '$%s: %s%s',
                $argument->name,
                $argument->getType(),
                $argument->defaultValueExists() ? ' = ' . Printer::doPrint(AST::astFromValue($argument->defaultValue, $argument->getType())) : '',
            );
            $arguments[] = sprintf('%s: $%s', $argument->name, $argument->name);
        }
        $returnType = Type::getNamedType($field->getType());
        $selection = match (true) {
            $returnType instanceof HasFieldsType && $returnType->hasField('id') => ' { id }',
            $returnType instanceof HasFieldsType, $returnType instanceof UnionType => ' { __typename }',
            default => '',
        };

        return sprintf(
            'mutation%s { %s%s%s }',
            $variableDefinitions === [] ? '' : '(' . implode(', ', $variableDefinitions) . ')',
            $field->name,
            $arguments === [] ? '' : '(' . implode(', ', $arguments) . ')',
            $selection,
        );
    }
}
