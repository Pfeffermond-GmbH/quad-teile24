<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlApiBundle\Diagnostics;

use GraphQL\Language\AST\ArgumentNode;
use GraphQL\Language\AST\BooleanValueNode;
use GraphQL\Language\AST\DocumentNode;
use GraphQL\Language\AST\ListValueNode;
use GraphQL\Language\AST\Node;
use GraphQL\Language\AST\NodeKind;
use GraphQL\Language\AST\ObjectValueNode;
use GraphQL\Language\AST\OperationDefinitionNode;
use GraphQL\Language\AST\StringValueNode;
use GraphQL\Language\AST\ValueNode;
use GraphQL\Language\AST\VariableDefinitionNode;
use GraphQL\Language\AST\VariableNode;
use GraphQL\Language\Printer;
use GraphQL\Language\Visitor;
use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\ListOfType;
use GraphQL\Type\Definition\NonNull;
use GraphQL\Type\Definition\Type;
use GraphQL\Type\Schema;
use GraphQL\Utils\AST;
use GraphQL\Utils\TypeInfo;
use Pickware\GraphqlBundle\Schema\SensitiveInput;
use Pickware\PhpStandardLibrary\Json\Json;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Prints a validated request for the diagnostic log with the value of every argument and input field the schema
 * marks as sensitive replaced, whether the value is a literal in the query or a variable.
 */
#[Exclude]
final class GraphQLRequestRedactor
{
    public const REDACTED = '[REDACTED]';

    /** @var array<string, true> */
    private array $sensitiveVariableNames = [];

    /** @var list<string> */
    private array $sensitiveValues = [];

    private function __construct(private readonly Schema $schema) {}

    /**
     * @param array<string, mixed>|null $variables
     * @return array{body: string, sensitiveValues: list<string>}
     */
    public static function redact(Schema $schema, DocumentNode $document, ?array $variables, ?string $operationName): array
    {
        $redactor = new self($schema);
        $redactedDocument = $document->cloneDeep();
        $redactor->redactArguments($redactedDocument);
        $redactedVariables = $redactor->redactVariables($redactedDocument, $variables, $operationName);

        return [
            'body' => Json::stringify([
                'query' => Printer::doPrint($redactedDocument),
                'operationName' => $operationName,
                'variables' => $redactedVariables,
            ]),
            'sensitiveValues' => array_values(array_unique($redactor->sensitiveValues)),
        ];
    }

    private function redactArguments(DocumentNode $document): void
    {
        $typeInfo = new TypeInfo($this->schema);
        Visitor::visit($document, Visitor::visitWithTypeInfo($typeInfo, [
            NodeKind::ARGUMENT => function(Node $argument) use ($typeInfo): ?Node {
                $definition = $typeInfo->getArgument();
                if ($argument instanceof ArgumentNode && $definition !== null) {
                    $argument->value = $this->redactLiteral(
                        $argument->value,
                        $definition->getType(),
                        SensitiveInput::isSensitive($definition),
                    );
                }

                return null;
            },
        ]));
    }

    /**
     * @param array<string, mixed>|null $variables
     * @return array<string, mixed>|null
     */
    private function redactVariables(DocumentNode $document, ?array $variables, ?string $operationName): ?array
    {
        // The whole document is printed, so the defaults of every operation are redacted, not only the selected one's.
        foreach ($document->definitions as $operation) {
            if ($operation instanceof OperationDefinitionNode) {
                $this->redactVariableDefaults($operation);
            }
        }

        $variableTypes = [];
        foreach (AST::getOperationAST($document, $operationName)->variableDefinitions ?? [] as $definition) {
            $variableTypes[$definition->variable->name->value] = $this->variableType($definition);
        }

        if ($variables === null) {
            return null;
        }

        $redactedVariables = [];
        foreach ($variables as $name => $value) {
            $type = $variableTypes[$name] ?? null;
            if ($type === null || isset($this->sensitiveVariableNames[$name])) {
                $redactedVariables[$name] = $this->redactValue($value);

                continue;
            }
            $redactedVariables[$name] = $this->redactVariableValue($value, $type);
        }

        return $redactedVariables;
    }

    private function redactVariableDefaults(OperationDefinitionNode $operation): void
    {
        foreach ($operation->variableDefinitions as $definition) {
            if ($definition->defaultValue === null) {
                continue;
            }
            $type = $this->variableType($definition);
            $definition->defaultValue = $this->redactLiteral(
                $definition->defaultValue,
                $type,
                isset($this->sensitiveVariableNames[$definition->variable->name->value]) || $type === null,
            );
        }
    }

    private function variableType(VariableDefinitionNode $definition): ?Type
    {
        return AST::typeFromAST(fn(string $typeName): ?Type => $this->schema->getType($typeName), $definition->type);
    }

    /**
     * @template TLiteral of ValueNode&Node
     * @param TLiteral $literal
     * @return TLiteral|StringValueNode
     */
    private function redactLiteral(ValueNode $literal, ?Type $type, bool $isSensitive): ValueNode
    {
        if (!$isSensitive) {
            $this->redactSensitiveLiteralsIn($literal, $type);

            return $literal;
        }
        $this->collectLiteralValues($literal);
        if ($literal instanceof VariableNode) {
            return $literal;
        }

        return new StringValueNode(['value' => self::REDACTED]);
    }

    private function redactSensitiveLiteralsIn(ValueNode $literal, ?Type $type): void
    {
        if ($type instanceof NonNull) {
            $type = $type->getWrappedType();
        }
        if ($type instanceof ListOfType) {
            if (!$literal instanceof ListValueNode) {
                $this->redactSensitiveLiteralsIn($literal, $type->getWrappedType());

                return;
            }
            foreach ($literal->values as $item) {
                $this->redactSensitiveLiteralsIn($item, $type->getWrappedType());
            }
        } elseif ($type instanceof InputObjectType && $literal instanceof ObjectValueNode) {
            foreach ($literal->fields as $field) {
                $fieldDefinition = $type->findField($field->name->value);
                $field->value = $this->redactLiteral(
                    $field->value,
                    $fieldDefinition?->getType(),
                    $fieldDefinition !== null && SensitiveInput::isSensitive($fieldDefinition),
                );
            }
        }
    }

    private function collectLiteralValues(ValueNode $literal): void
    {
        if ($literal instanceof VariableNode) {
            $this->sensitiveVariableNames[$literal->name->value] = true;
        } elseif ($literal instanceof ListValueNode) {
            foreach ($literal->values as $item) {
                $this->collectLiteralValues($item);
            }
        } elseif ($literal instanceof ObjectValueNode) {
            foreach ($literal->fields as $field) {
                $this->collectLiteralValues($field->value);
            }
        } elseif (!$literal instanceof BooleanValueNode && property_exists($literal, 'value')) {
            $this->collectValue($literal->value);
        }
    }

    private function redactVariableValue(mixed $value, Type $type): mixed
    {
        if ($type instanceof NonNull) {
            $type = $type->getWrappedType();
        }
        if ($type instanceof ListOfType) {
            if (is_array($value) && array_is_list($value)) {
                return array_map(fn(mixed $item): mixed => $this->redactVariableValue($item, $type->getWrappedType()), $value);
            }

            return $this->redactVariableValue($value, $type->getWrappedType());
        }
        if (!$type instanceof InputObjectType || !is_array($value)) {
            return $value;
        }

        $redacted = [];
        foreach ($value as $fieldName => $fieldValue) {
            $fieldDefinition = $type->findField((string) $fieldName);
            if ($fieldDefinition === null) {
                $redacted[$fieldName] = $fieldValue;
            } elseif (SensitiveInput::isSensitive($fieldDefinition)) {
                $redacted[$fieldName] = $this->redactValue($fieldValue);
            } else {
                $redacted[$fieldName] = $this->redactVariableValue($fieldValue, $fieldDefinition->getType());
            }
        }

        return $redacted;
    }

    private function redactValue(mixed $value): string
    {
        $this->collectValue($value);

        return self::REDACTED;
    }

    private function collectValue(mixed $value): void
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                $this->collectValue($item);
            }
        } elseif (is_string($value) || is_int($value) || is_float($value)) {
            $value = (string) $value;
            if ($value !== '') {
                $this->sensitiveValues[] = $value;
            }
        }
    }
}
